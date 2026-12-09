<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class StaffChatController extends Controller
{
    private const TABLE = 'staff_chat_messages';

    private function rolesFor(User $actor): array
    {
        abort_unless($actor->isActive() && ($actor->isAdmin() || $actor->isOfficial() || $actor->isDeru()), 403);

        // Any active staff member can contact any other active staff member.
        return ['admin', 'official', 'dao', 'deru'];
    }

    private function contactsQuery(User $actor): Builder
    {
        return DB::table('users')
            ->whereIn('role', $this->rolesFor($actor))
            ->where('id', '<>', $actor->id)
            ->where('is_active', true);
    }

    private function ready(): void
    {
        abort_unless(Schema::hasTable(self::TABLE), 503, 'Staff chat is not available yet.');
    }

    private function peer(User $actor, int $id): object
    {
        $peer = $this->contactsQuery($actor)->where('id', $id)->first(['id', 'name', 'role']);
        abort_unless($peer, 404);

        return $peer;
    }

    private function conversation(int $actor, int $peer): Builder
    {
        return DB::table(self::TABLE)->where(function (Builder $query) use ($actor, $peer): void {
            $query->where(fn (Builder $q) => $q->where('sender_id', $actor)->where('recipient_id', $peer))
                ->orWhere(fn (Builder $q) => $q->where('sender_id', $peer)->where('recipient_id', $actor));
        });
    }

    private function hiddenThrough(int $actor, int $peer): int
    {
        if (!Schema::hasTable('staff_chat_history_preferences')) return 0;
        return (int) DB::table('staff_chat_history_preferences')->where('user_id', $actor)->where('peer_id', $peer)->value('hidden_through_id');
    }

    private function visibleMessages(Builder $query, int $actor): Builder
    {
        if (!Schema::hasTable('staff_chat_history_preferences')) return $query;
        return $query->whereNotExists(function (Builder $q) use ($actor) {
            $q->selectRaw('1')->from('staff_chat_history_preferences as h')->where('h.user_id', $actor)
                ->whereRaw('h.peer_id = CASE WHEN staff_chat_messages.sender_id = ? THEN staff_chat_messages.recipient_id ELSE staff_chat_messages.sender_id END', [$actor])
                ->whereColumn('staff_chat_messages.id', '<=', 'h.hidden_through_id');
        });
    }

    public function deleteConversation(Request $request, int $peer): JsonResponse
    {
        $actor = $request->user();
        $this->peer($actor, $peer);
        $this->ready();
        abort_unless(Schema::hasTable('staff_chat_history_preferences'), 503, 'Chat history migration required.');
        $actorId = (int) $actor->id;
        $through = DB::transaction(function () use ($actorId, $peer) {
            DB::table('staff_chat_history_preferences')->insertOrIgnore(['user_id'=>$actorId,'peer_id'=>$peer,'hidden_through_id'=>0]);
            $pref = DB::table('staff_chat_history_preferences')->where('user_id',$actorId)->where('peer_id',$peer);
            $old = (int) (clone $pref)->lockForUpdate()->first()->hidden_through_id;
            $through = max($old, (int) $this->conversation($actorId,$peer)->max('id'));
            $pref->update(['hidden_through_id'=>$through]);
            // Mark only incoming messages hidden by this user's request as read.
            DB::table(self::TABLE)->where('recipient_id',$actorId)->where('sender_id',$peer)->where('id','<=',$through)->whereNull('read_at')->update(['read_at'=>now(),'updated_at'=>now()]);
            \App\Models\UserNotification::query()->where('user_id', $actorId)->where('type', 'staff_chat')
                ->whereIn('source_id', DB::table(self::TABLE)->where('recipient_id', $actorId)->where('sender_id', $peer)->where('id', '<=', $through)->select('id'))
                ->where('is_read', false)->update(['is_read'=>true, 'read_at'=>now()]);
            return $through;
        });
        return $this->json(['hidden_through_id'=>$through]);
    }

    private function payload(object $message, int $actor): array
    {
        return [
            'id' => (int) $message->id,
            'mine' => (int) $message->sender_id === $actor,
            'body' => $message->body,
            'created_at' => \Illuminate\Support\Carbon::parse($message->created_at, config('app.timezone'))->toIso8601String(),
            'read' => $message->read_at !== null,
            'client_token' => (int) $message->sender_id === $actor ? ($message->client_token ?? null) : null,
        ];
    }

    private function json(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status)->header('Cache-Control', 'private, no-store');
    }

    /** Lightweight authorized directory for initial page rendering; no message-history queries. */
    public function directory(User $actor): array
    {
        $contacts = $this->contactsQuery($actor);
        $columns = ['id', 'name', 'role'];
        $hasPhoto = Schema::hasColumn('users', 'profile_photo_path');
        if ($hasPhoto) { $columns[] = 'profile_photo_path'; }
        $hasPresence = Schema::hasColumn('users', 'last_seen_at');
        if ($hasPresence) { $columns[] = 'last_seen_at'; }
        return $contacts->orderBy('name')->orderBy('id')->get($columns)
            ->map(function ($person) use ($hasPresence, $hasPhoto) {
                $online = $hasPresence && $person->last_seen_at
                    && \Illuminate\Support\Carbon::parse($person->last_seen_at)->gte(now()->subMinutes(2));
                return [
                    'id' => (int) $person->id,
                    'name' => $person->name,
                    'photo_url' => $hasPhoto && !empty($person->profile_photo_path)
                        ? route('staff-chat.avatar', ['peer' => $person->id, 'v' => substr(hash('sha256', $person->profile_photo_path), 0, 16)], false)
                        : null,
                    'role' => \App\Support\WebsiteRoleLabel::format($person->role === 'dao' ? 'official' : $person->role),
                    'online' => $hasPresence ? (bool) $online : null,
                    'unread' => 0,
                    'latest_unread_id' => 0,
                    'latest_id' => 0,
                    'preview' => null,
                    'preview_mine' => false,
                    'latest_at' => null,
                ];
            })->all();
    }

    public function contacts(Request $request): JsonResponse
    {
        $actor = $request->user();
        $contacts = $this->contactsQuery($actor);
        $this->ready();
        $unread = $this->visibleMessages(DB::table(self::TABLE), (int) $actor->id)
            ->where('recipient_id', $actor->id)->whereNull('read_at')
            ->whereIn('sender_id', (clone $contacts)->select('id'))
            ->selectRaw('sender_id, COUNT(*) AS unread_count, MAX(id) AS latest_unread_id')
            ->groupBy('sender_id')->get()->keyBy('sender_id');
        $actorId = (int) $actor->id;
        $latestIds = $this->visibleMessages(DB::table(self::TABLE), $actorId)
            ->where(fn (Builder $q) => $q->where('sender_id', $actorId)->orWhere('recipient_id', $actorId))
            ->selectRaw('CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END AS peer_id, MAX(id) AS latest_id', [$actorId])
            ->groupBy('peer_id');
        $latest = DB::table(self::TABLE.' as m')->joinSub($latestIds, 'latest', 'm.id', '=', 'latest.latest_id')
            ->get(['latest.peer_id', 'm.id', 'm.sender_id', 'm.body', 'm.created_at'])->keyBy('peer_id');
        $people = collect($this->directory($actor))->map(function (array $person) use ($unread, $latest, $actorId) {
            $last = $latest->get($person['id']);
            $pending = $unread->get($person['id']);
            return array_replace($person, [
                'unread' => (int) ($pending->unread_count ?? 0),
                'latest_unread_id' => (int) ($pending->latest_unread_id ?? 0),
                'latest_id' => (int) ($last->id ?? 0),
                'preview' => $last ? mb_substr($last->body, 0, 120) : null,
                'preview_mine' => $last && (int) $last->sender_id === $actorId,
                'latest_at' => $last ? \Illuminate\Support\Carbon::parse($last->created_at, config('app.timezone'))->toIso8601String() : null,
            ]);
        })->sortByDesc('latest_id')->values();

        return $this->json(['contacts' => $people, 'unread' => (int) $unread->sum('unread_count')]);
    }

    public function avatar(Request $request, int $peer, \App\Services\SecureUploadService $uploads)
    {
        // Match the chat contact allowlist; never relax the general profile-photo policy.
        $actor = $request->user();
        $this->peer($actor, $peer);
        abort_unless(Schema::hasColumn('users', 'profile_photo_path'), 404);
        $path = $this->contactsQuery($actor)->where('id', $peer)->value('profile_photo_path');
        $file = $uploads->resolve($path, ['profile-photos'], (array) config('secure_uploads.policies.profile_photo.allowed_mime_types', []));
        abort_unless($file, 404);
        $response = response()->file($file['absolute_path'], [
            'Content-Type' => $file['mime_type'],
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }

    private function typingKey(int $actor, int $peer): string
    {
        return 'staff-chat:typing:v1:'.$actor.':'.$peer;
    }

    public function typing(Request $request, int $peer): JsonResponse
    {
        $actor = $request->user();
        $this->peer($actor, $peer);
        $this->ready();
        $data = $request->validate(['typing' => 'required|boolean']);
        $key = $this->typingKey((int) $actor->id, $peer);
        if ($data['typing']) {
            Cache::put($key, true, 10);
        } else {
            Cache::forget($key);
        }
        return $this->json(['ok' => true]);
    }

    public function messages(Request $request, int $peer): JsonResponse
    {
        $actor = $request->user();
        $this->peer($actor, $peer);
        $this->ready();
        $data = $request->validate(['before' => 'nullable|integer|min:1']);
        $hiddenThrough = $this->hiddenThrough((int) $actor->id, $peer);
        $rows = $this->conversation((int) $actor->id, $peer)->where('id', '>', $hiddenThrough)
            ->when(isset($data['before']), fn (Builder $q) => $q->where('id', '<', $data['before']))
            ->orderByDesc('id')->limit(51)->get();
        $hasMore = $rows->count() > 50;
        $rows = $rows->take(50)->reverse()->values();

        return $this->json([
            'messages' => $rows->map(fn ($row) => $this->payload($row, (int) $actor->id)),
            'has_more' => $hasMore,
            'hidden_through_id' => $hiddenThrough,
            'typing' => $this->peerIsTyping($peer, (int) $actor->id),
        ]);
    }

    private function peerIsTyping(int $peer, int $actor): bool
    {
        try { return (bool) Cache::get($this->typingKey($peer, $actor), false); }
        catch (\Throwable) { return false; } // Chat history remains usable if transient cache is unavailable.
    }

    public function send(Request $request, int $peer): JsonResponse
    {
        $actor = $request->user();
        $this->peer($actor, $peer);
        $this->ready();
        $data = $request->validate(['body' => 'required|string|max:2000', 'client_token' => 'nullable|uuid']);
        $body = trim($data['body']);
        abort_if($body === '', 422, 'Enter a message.');
        $token = $data['client_token'] ?? null;
        abort_if($token !== null && ! Schema::hasColumn(self::TABLE, 'client_token'), 503, 'Chat upgrade migration is required.');
        $values = ['sender_id' => $actor->id, 'recipient_id' => $peer, 'body' => $body,
            'created_at' => now(), 'updated_at' => now()];
        if ($token !== null) { $values['client_token'] = $token; }
        try {
            $row = DB::transaction(function () use ($values, $actor, $peer) {
                $id = DB::table(self::TABLE)->insertGetId($values);
                \App\Services\WebsiteAudioDelivery::emit($peer, (int) $actor->id, 'moderate', 'chat', null, (int) $id);
                // The existing notification observer delivers after commit. No message text on the lock screen.
                \App\Models\UserNotification::query()->create([
                    'user_id' => $peer, 'type' => 'staff_chat', 'source_id' => $id,
                    'title' => 'Staff Chat', 'message' => 'You have a new staff message.', 'is_read' => false,
                ]);
                return DB::table(self::TABLE)->where('id', $id)->first();
            });
            $status = 201;
        } catch (UniqueConstraintViolationException $e) {
            if ($token === null) { throw $e; }
            $row = DB::table(self::TABLE)->where('sender_id', $actor->id)->where('client_token', $token)->first();
            if (! $row) { throw $e; }
            abort_if((int) $row->recipient_id !== $peer || $row->body !== $body, 409, 'Message retry token conflicts with an earlier message.');
            $status = 200;
        }
        try { Cache::forget($this->typingKey((int) $actor->id, $peer)); } catch (\Throwable) {}
        return $this->json(['message' => $this->payload($row, (int) $actor->id)], $status);
    }

    public function read(Request $request, int $peer): JsonResponse
    {
        $actor = $request->user();
        $this->peer($actor, $peer);
        $this->ready();
        $data = $request->validate([
            'first_id' => 'required|integer|min:1',
            'last_id' => 'required|integer|gte:first_id',
        ]);
        $count = DB::table(self::TABLE)
            ->where('recipient_id', $actor->id)->where('sender_id', $peer)
            ->whereBetween('id', [$data['first_id'], $data['last_id']])
            ->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        \App\Models\UserNotification::query()->where('user_id', $actor->id)->where('type', 'staff_chat')
            ->whereIn('source_id', DB::table(self::TABLE)->where('recipient_id', $actor->id)->where('sender_id', $peer)->whereBetween('id', [$data['first_id'], $data['last_id']])->select('id'))
            ->where('is_read', false)->update(['is_read'=>true, 'read_at'=>now()]);
        return $this->json(['updated' => $count]);
    }
}

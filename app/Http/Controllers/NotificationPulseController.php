<?php

namespace App\Http\Controllers;

use App\Services\NotificationBellService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationPulseController extends Controller
{
    public function __invoke(
        Request $request,
        NotificationBellService $notificationBell
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user,
            401,
            'Authentication is required.'
        );

        if ($request->boolean('bell')) {
            return response()->json([
                'user_id' => (int) $user->id,
                'bell_html' => view('components.notification-bell')->render(),
            ])->header('Cache-Control', 'no-store, private');
        }

        $payload = $notificationBell->pulseForUser(
            $user, true
        );

        return response()
            ->json([
                'version' => 1,
                'user_id' => (int) $user->id,

                'data' => $this->browserAudio($payload, (int) $user->id),

                'server_time_ms' => now()->getTimestampMs(),
                'server_time' => now()
                    ->toIso8601String(),
            ])
            ->header(
                'Cache-Control',
                'no-store, private'
            );
    }

    /**
     * The browser can receive the same event from both feeds. Filter at the
     * website boundary only. FCM, the mobile API and delivery rows stay intact.
     */
    private function browserAudio(array $payload, int $userId): array
    {
        $keys = ['audio_delivery_events', 'audio_events'];
        $ids = $chatIds = [];
        foreach ($keys as $key) {
            foreach ($payload[$key] ?? [] as $event) {
                $id = (int) ($event['subject_id'] ?? $event['id'] ?? 0);
                if (!$id) continue;
                if (($event['channel'] ?? '') === 'chat') $chatIds[$id] = $id;
                else $ids[$id] = $id;
            }
        }
        if (!$ids && !$chatIds) return $payload;

        $notices = $ids ? DB::table('notifications')
            ->where('user_id', $userId)->whereIn('id', array_values($ids))
            ->get(['id', 'type', 'source_id', 'is_read'])->keyBy('id') : [];
        $chats = $chatIds ? DB::table('staff_chat_messages')
            ->where('recipient_id', $userId)->whereIn('id', array_values($chatIds))
            ->whereNull('read_at')->pluck('id')->flip() : [];

        foreach ($keys as $key) {
            if (!isset($payload[$key])) continue;
            $events = [];
            foreach ($payload[$key] as $event) {
                $id = (int) ($event['subject_id'] ?? $event['id'] ?? 0);
                if (($event['channel'] ?? '') === 'chat') {
                    if (!isset($chats[$id])) continue;
                } else {
                    $notice = $notices[$id] ?? null;
                    if (!$notice || $notice->is_read) continue;
                    $event['type'] = (string) $notice->type;
                    $event['source_id'] = (int) $notice->source_id;
                }
                $events[] = $event;
            }
            $payload[$key] = $events;
        }
        return $payload;
    }
}
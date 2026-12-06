<?php

namespace App\Observers;

use App\Models\UserNotification;
use App\Services\FirebasePushService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;
use Throwable;

class UserNotificationPushObserver implements ShouldHandleEventsAfterCommit
{
    public function created(UserNotification $notification): void
    {
        $this->schedulePush($notification);
    }

    public function updated(UserNotification $notification): void
    {
        /*
         * Several established TabangNow workflows intentionally use
         * updateOrCreate() for one notification row per user/type/source.
         *
         * A created-only observer therefore misses later real updates such as
         * a complaint/status notification being refreshed. Deliver another
         * native push only when user-visible notification content changed or
         * the row was explicitly made unread again.
         *
         * Read/acknowledge-only updates are deliberately excluded so opening
         * or acknowledging a notification can never generate another push.
         */
        if ((bool) $notification->is_read) {
            return;
        }

        if (! $notification->wasChanged([
            'type',
            'source_id',
            'title',
            'message',
            'is_read',
            'web_audio_event',
        ])) {
            return;
        }

        $this->schedulePush($notification);
    }

    private function schedulePush(UserNotification $notification): void
    {
        $push = app(FirebasePushService::class);

        if (! $push->isConfigured()) {
            return;
        }

        $notificationId = (int) $notification->id;
        $audioEvent = (string) $notification->web_audio_event;

        app()->terminating(function () use ($notificationId, $audioEvent): void {
            try {
                $notification = UserNotification::query()->find($notificationId);

                if (! $notification) {
                    return;
                }

                // Do not let a shared browser read suppress a phone's first
                // audible delivery. Replaced events must not be re-sent.
                if (! self::shouldDeliver($notification, $audioEvent)) {
                    return;
                }

                app(FirebasePushService::class)->sendForNotification($notification);
            } catch (Throwable $exception) {
                Log::warning('Deferred Firebase push delivery failed.', [
                    'notification_id' => $notificationId,
                    'error' => $exception->getMessage(),
                ]);
            }
        });
    }

    public static function shouldDeliver(UserNotification $notification, string $audioEvent): bool
    {
        if ($audioEvent !== '' && (string) $notification->web_audio_event !== $audioEvent) {
            return false;
        }
        if (! $notification->is_read) {
            return true;
        }
        return $audioEvent !== '' && $notification->type !== 'staff_chat'
            && in_array(app(FirebasePushService::class)->resolveDeliveryTier($notification), ['critical', 'moderate', 'low'], true);
    }

}

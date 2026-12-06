<?php

namespace App\Services;

use App\Models\MobilePushToken;
use App\Models\UserNotification;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;
use Throwable;

class FirebasePushService
{
    private const MESSAGING_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function isConfigured(): bool
    {
        return (bool) config('services.firebase.push_enabled', false)
            && trim((string) config('services.firebase.project_id')) !== ''
            && trim((string) config('services.firebase.service_account_json_base64')) !== '';
    }

    public function sendForNotification(UserNotification $notification): void
    {
        if (! $this->isConfigured() || empty($notification->user_id)) {
            return;
        }

        $tokens = MobilePushToken::query()
            ->active()
            ->where('user_id', (int) $notification->user_id)
            ->orderByDesc('last_seen_at')
            ->get();

        if ($tokens->isEmpty()) {
            return;
        }

        try {
            $credentials = $this->credentials();
            $projectId = trim((string) config('services.firebase.project_id'));
            $accessToken = $this->accessToken($credentials);
        } catch (Throwable $exception) {
            Log::warning('Firebase push authentication failed.', [
                'notification_id' => (int) $notification->id,
                'error' => $exception->getMessage(),
            ]);

            return;
        }

        $alertTier = $this->resolveDeliveryTier($notification);

        foreach ($tokens as $pushToken) {
            try {
                $response = $this->sendToToken(
                    $projectId,
                    $accessToken,
                    $pushToken,
                    $notification,
                    $alertTier
                );

                if ($response->status() === 401) {
                    $this->forgetAccessToken($credentials);
                    $accessToken = $this->accessToken($credentials);
                    $response = $this->sendToToken(
                        $projectId,
                        $accessToken,
                        $pushToken,
                        $notification,
                        $alertTier
                    );
                }

                if ($response->successful()) {
                    $pushToken->forceFill(['last_seen_at' => now()])->save();
                    continue;
                }

                if ($this->isUnregisteredResponse($response)) {
                    $pushToken->forceFill(['revoked_at' => now()])->save();
                    continue;
                }

                Log::warning('Firebase push delivery failed.', [
                    'notification_id' => (int) $notification->id,
                    'push_token_id' => (int) $pushToken->id,
                    'status' => $response->status(),
                    'firebase_status' => data_get($response->json(), 'error.status'),
                ]);
            } catch (Throwable $exception) {
                Log::warning('Firebase push delivery raised an exception.', [
                    'notification_id' => (int) $notification->id,
                    'push_token_id' => (int) $pushToken->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function sendToToken(
        string $projectId,
        string $accessToken,
        MobilePushToken $pushToken,
        UserNotification $notification,
        string $alertTier
    ): Response {
        $type = strtolower(trim((string) ($notification->type ?? 'notification')));
        $androidPresentation = $this->deliveryPresentation($type, $alertTier);
        // Delivery priority and TTL follow the shared, resolved channel.
        $deliveryTier = match ($androidPresentation['channel_id']) {
            'tabangnow_notifications_v4' => 'critical',
            'tabangnow_moderate_v2' => 'moderate',
            'tabangnow_silent_v1' => 'silent',
            default => 'low',
        };
        $highPriority = $deliveryTier !== 'silent';

        $title = trim((string) ($notification->title ?: 'TabangNow notification'));
        $body = trim((string) ($notification->message ?: $notification->title ?: 'You have a new notification.'));

        $ttl = match ($deliveryTier) {
            'critical' => '900s',
            'moderate' => '3600s',
            default => '86400s',
        };

        /*
         * CRITICAL / Code Red must run through the existing Flutter alarm
         * handler, including in the Android background isolate. When an FCM
         * notification payload is present Android auto-renders it and does
         * not call that handler, so FLAG_INSISTENT and repeating vibration
         * never start. Send high-priority DATA-ONLY for Code Red, using data-only transport for all audible tiers so the app can arbitrate.
         * Only Silent remains Android-managed.
         * Do not send both payload types for one alert: that duplicates sound.
         */
        $message = [
            'token' => (string) $pushToken->fcm_token,
            'data' => [
                'notification_id' => (string) $notification->id,
                'type' => $type,
                'source_id' => $notification->source_id !== null
                    ? (string) $notification->source_id
                    : '',
                'alert_tier' => $deliveryTier,
                'audio_policy' => '2',
                'audio_suppressed' => $deliveryTier === 'silent' ? '1' : '0',
                'audio_event' => (string) ($notification->web_audio_event ?? ''),
                'title' => Str::limit($title, 120, ''),
                'body' => Str::limit($body, 900, ''),
            ],
            'android' => [
                'priority' => $highPriority ? 'high' : 'normal',
                'ttl' => $ttl,
            ],
        ];

        if ($deliveryTier === 'silent') {
            $message['notification'] = [
                'title' => Str::limit($title, 120, ''),
                'body' => Str::limit($body, 900, ''),
            ];
            $message['android']['notification'] = $androidPresentation;
        }

        return Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(12)
            ->post(
                'https://fcm.googleapis.com/v1/projects/' . rawurlencode($projectId) . '/messages:send',
                ['message' => $message]
            );
    }

    /**
     * Keep background Android sound/vibration routing identical to Flutter's
     * existing _tierFromData policy. Android 8+ controls the actual vibration
     * and sound through the user's notification-channel settings.
     *
     * The channel IDs and raw sound names already exist in released apps;
     * changing them would require an app update and could override preferences.
     * The silent channel deliberately has no sound property.
     *
     * @return array<string, string>
     */
    private function androidPresentation(string $type, string $alertTier): array
    {
        $type = strtolower(trim($type));
        $alertTier = $alertTier === 'silent'
            ? 'silent'
            : (self::operationalTier($type) ?? ($alertTier === 'critical' ? 'moderate' : $alertTier));

        return match ($alertTier) {
            'critical' => [
                'channel_id' => 'tabangnow_notifications_v4',
                'sound' => 'tabangnow_notification_v4',
            ],
            'moderate' => [
                'channel_id' => 'tabangnow_moderate_v2',
                'sound' => 'tabangnow_moderate_v1',
            ],
            'low' => [
                'channel_id' => 'tabangnow_low_v2',
                'sound' => 'tabangnow_low_v1',
            ],
            default => ['channel_id' => 'tabangnow_silent_v1'],
        };
    }

    /** Recipient-only delivery; sender receipts remain silent. */
    public function resolveDeliveryTier(UserNotification $notification): string
    {
        $tier = WebsiteAudioDelivery::tier($notification);
        // Known event classes follow the operational policy, not a stale
        // severity-based tier stored before this correction. Unknown event
        // classes retain their original issued tier when available.
        if ($tier === 'silent' || self::operationalTier((string) $notification->type) !== null
            || !$notification->exists || !$notification->web_audio_event) {
            return $tier;
        }
        $stored = WebsiteAudioDelivery::storedTier($notification);
        return $stored === 'critical' ? 'moderate' : ($stored ?? $tier);
    }

    private function deliveryPresentation(string $type, string $tier): array
    {
        return $this->androidPresentation($type, $tier);
    }

    /** Shared event policy for API, stored browser events and Android transport. */
    public static function operationalTier(string $type): ?string
    {
        return match (strtolower(trim($type))) {
            'announcement', 'calamity', 'mobile_emergency', 'emergency',
            'incident', 'incident_reported', 'incident_message',
            'assigned_incident', 'incident_assigned', 'new_assigned_incident',
            'dispatch', 'escalation' => 'critical',
            'staff_chat', 'incident_update', 'incident_updated', 'incident_status_update',
            'mobile_emergency_acknowledged', 'tanod_alert', 'tanod_task',
            'tanod_task_assigned', 'task_assigned' => 'moderate',
            'mobile_emergency_resolved', 'status_update', 'resolved',
            'tanod_task_update', 'tanod_task_response', 'task_update' => 'low',
            'mobile_emergency_received', 'case_created', 'case_updated', 'case_deleted',
            'system' => 'silent',
            default => null,
        };
    }

    public function resolveAlertTier(UserNotification $notification): string
    {
        $type = strtolower(trim((string) ($notification->type ?? 'notification')));

        return self::operationalTier($type) ?? match ($type) {
            'user_registration', 'resident_complaint', 'community_problem',
            'account_deactivated' => 'moderate',
            default => 'low',
        };
    }

    private function isUnregisteredResponse(Response $response): bool
    {
        $details = data_get($response->json(), 'error.details', []);

        if (! is_array($details)) {
            return false;
        }

        foreach ($details as $detail) {
            if (
                is_array($detail)
                && strtoupper((string) ($detail['errorCode'] ?? '')) === 'UNREGISTERED'
            ) {
                return true;
            }
        }

        return false;
    }

    private function credentials(): array
    {
        $encoded = trim((string) config('services.firebase.service_account_json_base64'));
        $decoded = base64_decode($encoded, true);

        if ($decoded === false || trim($decoded) === '') {
            throw new RuntimeException('Firebase service account Base64 is invalid.');
        }

        try {
            $credentials = json_decode($decoded, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Firebase service account JSON is invalid.', 0, $exception);
        }

        if (! is_array($credentials)) {
            throw new RuntimeException('Firebase service account JSON must decode to an object.');
        }

        foreach (['client_email', 'private_key'] as $requiredKey) {
            if (trim((string) ($credentials[$requiredKey] ?? '')) === '') {
                throw new RuntimeException("Firebase service account is missing {$requiredKey}.");
            }
        }

        return $credentials;
    }

    private function accessToken(array $credentials): string
    {
        $cacheKey = $this->accessTokenCacheKey($credentials);

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(50),
            fn (): string => $this->fetchAccessToken($credentials)
        );
    }

    private function forgetAccessToken(array $credentials): void
    {
        Cache::forget($this->accessTokenCacheKey($credentials));
    }

    private function accessTokenCacheKey(array $credentials): string
    {
        return 'firebase:fcm:oauth:' . sha1((string) $credentials['client_email']);
    }

    private function fetchAccessToken(array $credentials): string
    {
        $tokenUri = trim((string) ($credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token'));
        $now = time();

        $header = $this->base64UrlEncode(json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
        ], JSON_THROW_ON_ERROR));

        $claims = $this->base64UrlEncode(json_encode([
            'iss' => (string) $credentials['client_email'],
            'scope' => self::MESSAGING_SCOPE,
            'aud' => $tokenUri,
            'iat' => $now,
            'exp' => $now + 3600,
        ], JSON_THROW_ON_ERROR));

        $unsignedJwt = $header . '.' . $claims;
        $signature = '';
        $privateKey = openssl_pkey_get_private((string) $credentials['private_key']);

        if ($privateKey === false) {
            throw new RuntimeException('Firebase private key could not be loaded.');
        }

        if (! openssl_sign($unsignedJwt, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Firebase OAuth JWT signing failed.');
        }

        $assertion = $unsignedJwt . '.' . $this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->acceptJson()
            ->timeout(12)
            ->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Firebase OAuth token request failed with HTTP ' . $response->status() . '.'
            );
        }

        $accessToken = trim((string) data_get($response->json(), 'access_token'));

        if ($accessToken === '') {
            throw new RuntimeException('Firebase OAuth response did not include an access token.');
        }

        return $accessToken;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}

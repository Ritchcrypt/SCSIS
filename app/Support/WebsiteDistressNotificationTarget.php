<?php

namespace App\Support;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use App\Models\UserNotification;

final class WebsiteDistressNotificationTarget
{
    public const TYPES = ['mobile_emergency', 'mobile_emergency_received', 'mobile_emergency_acknowledged', 'mobile_emergency_resolved'];

    public static function url(User $user, UserNotification $notification): string
    {
        $staff = $user->isAdmin() || $user->isOfficial() || $user->isDeru();
        $fallback = $staff ? ($user->isAdmin() ? 'admin.mobile-sos.index' : ($user->isDeru() ? 'deru.mobile-sos.index' : 'official.mobile-sos.index')) : 'resident.mobile-sos.index';
        if (!$user->isActive() || (!$staff && !$user->isResident())) return route('dashboard');
        $alert = $notification->source_id ? MobileEmergencyAlert::query()->find($notification->source_id) : null;
        if (!$alert) return route($fallback);
        if (strtolower(trim((string) $notification->type)) === 'mobile_emergency' && $staff) return route('emergency-alerts.show', $alert);
        if ((int) $alert->user_id === (int) $user->id && ($alert->source === 'mobile' || ($alert->source === 'website' && $alert->installation_id === 'website-user-'.(int) $user->id))) {
            return route('distress-signal.create', ['receipt'=>1, 'receipt_id'=>$alert->id]);
        }
        return route($fallback);
    }
}

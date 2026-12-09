<?php

namespace App\Providers;

use App\Listeners\NotifyPendingResidentRegistration;
use App\Listeners\RecordAuthenticationActivity;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\EmergencyHotline;
use App\Models\Incident;
use App\Models\IncidentMessage;
use App\Models\MobileEmergencyAlert;
use App\Models\ResidentComplaint;
use App\Models\TanodProfile;
use App\Models\TanodTask;
use App\Models\User;
use App\Models\UserNotification;
use App\Observers\IncidentMessageNotificationObserver;
use App\Observers\MobileEmergencyAlertNotificationObserver;
use App\Observers\ResidentComplaintNotificationObserver;
use App\Observers\TanodTaskNotificationObserver;
use App\Observers\UserAccountNotificationObserver;
use App\Observers\UserNotificationPushObserver;
use App\Policies\ActivityLogPolicy;
use App\Policies\AnnouncementPolicy;
use App\Policies\EmergencyHotlinePolicy;
use App\Policies\IncidentPolicy;
use App\Policies\ResidentComplaintPolicy;
use App\Policies\TanodProfilePolicy;
use App\Policies\UserNotificationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        foreach ([
            Login::class,
            Logout::class,
            Failed::class,
            Lockout::class,
            Registered::class,
            PasswordReset::class,
            Verified::class,
        ] as $authenticationEvent) {
            Event::listen(
                $authenticationEvent,
                RecordAuthenticationActivity::class
            );
        }

        Event::listen(
            Registered::class,
            NotifyPendingResidentRegistration::class
        );

        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(EmergencyHotline::class, EmergencyHotlinePolicy::class);
        Gate::policy(Incident::class, IncidentPolicy::class);
        Gate::policy(ResidentComplaint::class, ResidentComplaintPolicy::class);
        Gate::policy(TanodProfile::class, TanodProfilePolicy::class);
        Gate::policy(UserNotification::class, UserNotificationPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Gate::define(
            'viewReports',
            fn (User $user): bool => $user->isActive() && $user->isAdmin()
        );

        Gate::define('viewWebsiteReports', fn (User $user): bool => $user->isActive() && ($user->isAdmin() || $user->isOfficial()));

        Gate::define(
            'manageSystemBranding',
            fn (User $user): bool => $user->isActive() && $user->isAdmin()
        );

        Gate::define(
            'viewUserPresence',
            fn (User $user): bool => $user->isActive() && $user->isAdmin()
        );

        Gate::define(
            'viewBarangayMap',
            fn (User $user): bool => $user->isActive()
                && ($user->isAdmin() || $user->isOfficial() || $user->isDeru())
        );

        Gate::define(
            'manageBarangays',
            fn (User $user): bool => $user->isActive()
                && ($user->isAdmin() || $user->isOfficial() || $user->isDeru())
        );

        Gate::define(
            'manageIncidentCategories',
            fn (User $user): bool => $user->isActive()
                && ($user->isAdmin() || $user->isOfficial() || $user->isDeru())
        );

        Password::defaults(function (): Password {
            return Password::min(12)
                ->mixedCase()
                ->numbers()
                ->symbols();
        });
    }

    public function boot(): void
    {
        // Limit sensitive MFA actions per account, not per shared household IP.
        // Status lookups have their own separate, higher read-only limit.
        RateLimiter::for('tabangnow-mfa-sensitive', static function (Request $request): Limit {
            $userId = $request->user()?->getAuthIdentifier();
            $key = $userId === null
                ? 'ip:'.($request->ip() ?? 'unknown')
                : 'user:'.$userId;
            return Limit::perMinute(10)->by('mfa:'.$key);
        });
        Mail::extend('brevo', function () {
            $apiKey = trim((string) config('services.brevo.key'));

            if ($apiKey === '') {
                throw new RuntimeException(
                    'BREVO_API_KEY is not configured.'
                );
            }

            return (new BrevoTransportFactory)->create(
                new Dsn(
                    'brevo+api',
                    'default',
                    $apiKey
                )
            );
        });

        User::observe(UserAccountNotificationObserver::class);
        UserNotification::observe(UserNotificationPushObserver::class);
        IncidentMessage::observe(IncidentMessageNotificationObserver::class);
        MobileEmergencyAlert::observe(MobileEmergencyAlertNotificationObserver::class);
        TanodTask::observe(TanodTaskNotificationObserver::class);
        ResidentComplaint::observe(ResidentComplaintNotificationObserver::class);
    }
}

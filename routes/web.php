<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeletedDataRecoveryController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthBackgroundController;
use App\Http\Controllers\BarangayMapController;
use App\Http\Controllers\EmergencyModeController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\NotificationOpenController;
use App\Http\Controllers\NotificationPulseController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicDownloadController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentComplaintController;
use App\Http\Controllers\DashboardWelcomeImageController;
use App\Http\Controllers\RoleDashboardController;
use App\Http\Controllers\SystemBrandingController;
use App\Http\Controllers\ThemePreferenceController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Entry and Branding
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::get('/system-branding/logo', [SystemBrandingController::class, 'logo'])
    ->name('system-branding.logo');

// The selected auth image is public; only administrators can change it.
Route::get('/auth/background', [AuthBackgroundController::class, 'show'])
    ->name('auth-background.image');

Route::get('/download', [PublicDownloadController::class, 'index'])
    ->name('download');

Route::get('/download/apk', [PublicDownloadController::class, 'apk'])
    ->name('download.apk');

/*
|--------------------------------------------------------------------------
| Shared Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/current-location/barangay', \App\Http\Controllers\CurrentLocationController::class)
        ->middleware(['role:admin,official,dao,resident,deru','throttle:20,1'])->name('current-location.barangay');
    Route::get('/system-branding/sidebar-background', [\App\Http\Controllers\SidebarBackgroundController::class,'show'])->name('sidebar-background.image');
    Route::post(
        '/notifications/delete-all',
        [\App\Http\Controllers\NotificationOpenController::class, 'destroyAll']
    )->middleware('throttle:10,1')->name('notifications.destroy-all');

    Route::prefix('staff-chat')->name('staff-chat.')->middleware('role:admin,official,dao,deru')->group(function () {
        Route::get('/contacts', [\App\Http\Controllers\StaffChatController::class, 'contacts'])
            ->middleware('throttle:90,1,staff-chat-read')->name('contacts');
        Route::get('/{peer}/avatar', [\App\Http\Controllers\StaffChatController::class, 'avatar'])
            ->whereNumber('peer')->middleware('throttle:180,1,staff-chat-avatar')->name('avatar');
        Route::get('/{peer}/messages', [\App\Http\Controllers\StaffChatController::class, 'messages'])
            ->whereNumber('peer')->middleware('throttle:90,1,staff-chat-read')->name('messages');
        Route::post('/{peer}/messages', [\App\Http\Controllers\StaffChatController::class, 'send'])
            ->whereNumber('peer')->middleware('throttle:20,1,staff-chat-send')->name('send');
        Route::delete('/{peer}/conversation', [\App\Http\Controllers\StaffChatController::class, 'deleteConversation'])
            ->whereNumber('peer')->middleware('throttle:10,1,staff-chat-delete')->name('delete-conversation');
        Route::post('/{peer}/read', [\App\Http\Controllers\StaffChatController::class, 'read'])
            ->whereNumber('peer')->middleware('throttle:90,1,staff-chat-read')->name('read');
        Route::post('/{peer}/typing', [\App\Http\Controllers\StaffChatController::class, 'typing'])
            ->whereNumber('peer')->middleware('throttle:40,1,staff-chat-typing')->name('typing');
    });

    Route::get('/sidebar-module-badges', \App\Http\Controllers\SidebarModuleBadgeController::class)
        ->middleware('throttle:30,1')
        ->name('sidebar-module-badges.index');
    Route::post('/sidebar-module-badges/review', [\App\Http\Controllers\SidebarModuleBadgeController::class, 'review'])
        ->middleware('throttle:60,1')
        ->name('sidebar-module-badges.review');
    Route::get('/announcement-photos/{announcement}', [AnnouncementController::class, 'photo'])
        ->name('announcements.photo');

    Route::get('/dashboard/welcome-photo', [DashboardWelcomeImageController::class, 'show'])
        ->name('dashboard-welcome.image');
    Route::get('/dashboard/welcome-photo/status', [DashboardWelcomeImageController::class, 'status'])
        ->middleware('throttle:60,1')
        ->name('dashboard-welcome.status');

    Route::post('/presence/heartbeat', [PresenceController::class, 'heartbeat'])
        ->name('presence.heartbeat');

    Route::get('/dashboard', function () {
        $user = Auth::user();

        return match ($user?->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'deru' => redirect()->route('deru.dashboard'),
            'official', 'dao' => redirect()->route('official.dashboard'),
            'resident' => redirect()->route('resident.dashboard'),
            default => abort(403, 'Invalid user role.'),
        };
    })->name('dashboard');

    Route::get('/users/{user}/profile-photo', [UserManagementController::class, 'profilePhoto'])
        ->name('users.profile-photo');

    Route::patch('/theme-preference', [ThemePreferenceController::class, 'update'])
        ->name('theme-preference.update');

    Route::get('/incident-evidence/{evidenceId}/file', [IncidentController::class, 'showEvidenceFile'])
        ->name('incident-evidence.file');

    Route::get(
        '/notifications/pulse',
        NotificationPulseController::class
    )
        ->middleware('throttle:90,1,website-notification-pulse')
        ->name('notifications.pulse');

    Route::post(
        '/notifications/read-all',
        [NotificationOpenController::class, 'markAllRead']
    )
        ->name('notifications.read-all');

    Route::delete(
        '/notifications/{notification}',
        [NotificationOpenController::class, 'destroy']
    )
        ->name('notifications.destroy');
    Route::post(
        '/notifications/{notification}/open',
        [NotificationOpenController::class, 'open']
    )
        ->name('notifications.open');

    Route::get('/resident-complaint-proofs/{proof}/file', [ResidentComplaintController::class, 'proofFile'])
        ->name('resident-complaint-proofs.file');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::match(['patch', 'put'], '/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    Route::delete('/profile/other-sessions', [ProfileController::class, 'destroyOtherSessions'])
        ->name('profile.other-sessions.destroy');

    Route::delete('/profile/self-delete', [ProfileController::class, 'destroyOwnAccount'])
        ->name('profile.self-delete');
});

/*
|--------------------------------------------------------------------------
| Administrator Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active.user', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::post('/dashboard/welcome-photo', [DashboardWelcomeImageController::class, 'update'])
            ->middleware('throttle:6,1')
            ->name('dashboard-welcome-image.update');

        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');
        Route::post('/reports/live/pdf', [ReportController::class, 'exportLivePdf'])
            ->middleware('throttle:20,1')->name('reports.live.pdf');
        Route::get('/reports/download', [ReportController::class, 'downloadSelection'])
            ->name('reports.download.select');

        Route::post('/reports/download/pdf', [ReportController::class, 'downloadSelectedPdf'])
            ->name('reports.download.pdf');

        Route::get('/reports/pdf', [ReportController::class, 'downloadPdf'])
            ->middleware('signed')
            ->name('reports.pdf');

        Route::get('/reports/incidents/{incident}/pdf', [ReportController::class, 'downloadIncidentPdf'])
            ->name('reports.incident-pdf');
        Route::get('/reports/complaints/{residentComplaint}/pdf', [ReportController::class, 'downloadComplaintPdf'])
            ->name('reports.complaint-pdf');
        Route::get('/reports/sos/{mobileEmergencyAlert}/pdf', [ReportController::class, 'downloadSosPdf'])
            ->name('reports.sos-pdf');

        Route::get('/resident-complaints', [ResidentComplaintController::class, 'index'])
            ->name('resident-complaints.index');

        Route::get('/resident-complaints/{residentComplaint}', [ResidentComplaintController::class, 'show'])
            ->name('resident-complaints.show');

        Route::get('/resident-complaints/{residentComplaint}/evidence', [ResidentComplaintController::class, 'evidence'])
            ->name('resident-complaints.evidence');

        Route::post('/resident-complaints/{residentComplaint}/proofs', [ResidentComplaintController::class, 'storeProof'])
            ->name('resident-complaints.proofs.store');

        Route::patch('/resident-complaints/{residentComplaint}/status', [ResidentComplaintController::class, 'updateStatus'])
            ->name('resident-complaints.update-status');

        Route::delete('/resident-complaints/{residentComplaint}', [ResidentComplaintController::class, 'destroy'])
            ->name('resident-complaints.destroy');

        /* Preserve both established GET URLs without duplicate route names. */
        Route::get('/emergency-hotlines', [EmergencyModeController::class, 'index'])
            ->name('emergency-hotlines.index');

        Route::get('/emergency-mode', [EmergencyModeController::class, 'index'])
            ->name('emergency-mode.index');

        Route::post('/emergency-hotlines', [EmergencyModeController::class, 'store'])
            ->name('emergency-mode.store');

        Route::delete('/emergency-hotlines/{emergencyHotline}', [EmergencyModeController::class, 'destroy'])
            ->name('emergency-mode.destroy');

        Route::get('/presence/users', [PresenceController::class, 'users'])
            ->name('users.presence');

        Route::post('/barangays/quick-store', [IncidentController::class, 'quickStoreBarangay'])
            ->name('barangays.quick-store');

        Route::delete('/barangays/{barangayId}/quick-delete', [IncidentController::class, 'quickDeleteBarangay'])
            ->name('barangays.quick-delete');

        Route::post('/incident-categories/quick-store', [IncidentController::class, 'quickStoreCategory'])
            ->name('incident-categories.quick-store');

        Route::delete('/incident-categories/{categoryId}/quick-delete', [IncidentController::class, 'quickDeleteCategory'])
            ->name('incident-categories.quick-delete');

        Route::post('/system-branding/sidebar-background', [\App\Http\Controllers\SidebarBackgroundController::class,'update'])->middleware('throttle:6,1')->name('system-branding.sidebar-background.update');
        Route::delete('/system-branding/sidebar-background', [\App\Http\Controllers\SidebarBackgroundController::class,'reset'])->middleware('throttle:6,1')->name('system-branding.sidebar-background.reset');
        Route::get('/system-branding', [SystemBrandingController::class, 'edit'])
            ->name('system-branding.edit');

        Route::put('/system-branding', [SystemBrandingController::class, 'update'])
            ->name('system-branding.update');

        Route::post('/system-branding/auth-background', [AuthBackgroundController::class, 'update'])
            ->middleware('throttle:6,1')
            ->name('system-branding.auth-background.update');

        Route::delete('/system-branding/auth-background', [AuthBackgroundController::class, 'reset'])
            ->middleware('throttle:6,1')
            ->name('system-branding.auth-background.reset');

        Route::get('/users', [UserManagementController::class, 'index'])
            ->name('users.index');

        Route::get('/users/export', [UserManagementController::class, 'export'])
            ->name('users.export');

        Route::get('/users/create', [UserManagementController::class, 'create'])
            ->name('users.create');

        Route::post('/users', [UserManagementController::class, 'store'])
            ->name('users.store');

        Route::get('/users/{user}', [UserManagementController::class, 'show'])
            ->name('users.show');

        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])
            ->name('users.edit');

        Route::patch('/users/{user}', [UserManagementController::class, 'update'])
            ->name('users.update');

        Route::patch('/users/{user}/activate', [UserManagementController::class, 'activate'])
            ->name('users.activate');

        Route::patch('/users/{user}/decline-registration', [UserManagementController::class, 'declineRegistration'])
            ->name('users.decline-registration');

        Route::patch('/users/{user}/resend-decline-email', [UserManagementController::class, 'resendDeclineEmail'])
            ->middleware('throttle:3,10')
            ->name('users.resend-decline-email');

        Route::patch('/users/{user}/deactivate', [UserManagementController::class, 'deactivate'])
            ->name('users.deactivate');

        Route::patch('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])
            ->name('users.reset-password');

        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])
            ->name('users.destroy');

        /*
         * Activity Logs remain immutable per record. Admin may explicitly
         * reset the complete audit trail after destructive confirmation.
         */
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->name('activity-logs.index');

        Route::get('/activity-logs/deleted-data', [DeletedDataRecoveryController::class, 'index'])
            ->name('activity-logs.deleted-data.index');
        Route::post('/activity-logs/deleted-data/delete-all', [DeletedDataRecoveryController::class, 'destroyAll'])
            ->middleware('throttle:5,1')
            ->name('activity-logs.deleted-data.destroy-all');

        Route::patch('/activity-logs/deleted-data/{deletedDataArchive}/restore', [DeletedDataRecoveryController::class, 'restore'])
            ->name('activity-logs.deleted-data.restore');

        Route::delete('/activity-logs', [ActivityLogController::class, 'destroyAll'])
            ->name('activity-logs.destroy-all');

        Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show'])
            ->name('activity-logs.show');

        Route::get('/map', [BarangayMapController::class, 'index'])
            ->name('map.index');

        Route::get('/announcements', [AnnouncementController::class, 'index'])
            ->name('announcements.index');

        Route::post('/announcements', [AnnouncementController::class, 'store'])
            ->name('announcements.store');

        Route::post('/announcements/presets', [AnnouncementController::class, 'managePresets'])->middleware('throttle:30,1')->name('announcements.presets.manage');

        Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])
            ->name('announcements.edit');

        Route::patch('/announcements/{announcement}', [AnnouncementController::class, 'update'])
            ->name('announcements.update');

        Route::patch('/announcements/{announcement}/toggle', [AnnouncementController::class, 'toggle'])
            ->name('announcements.toggle');

        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
            ->name('announcements.destroy');

        Route::get('/incidents', [IncidentController::class, 'index'])
            ->name('incidents.index');

        Route::get('/incidents/create', [IncidentController::class, 'create'])
            ->name('incidents.create');

        Route::post('/incidents', [IncidentController::class, 'store'])
            ->name('incidents.store');

        Route::get('/incidents/{incident}', [IncidentController::class, 'show'])
            ->name('incidents.show');

        Route::patch('/incidents/{incident}/status', [IncidentController::class, 'updateStatus'])
            ->name('incidents.update-status');

        Route::match(['post', 'patch'], '/incidents/{incident}/escalate', [IncidentController::class, 'escalate'])
            ->name('incidents.escalate');

        Route::post('/incidents/{incident}/escalation-agencies', [IncidentController::class, 'updateEscalationAgencies'])
            ->name('incidents.agencies.update');

        Route::post('/incidents/{incident}/messages', [IncidentController::class, 'storeMessage'])
            ->name('incidents.messages.store');

        Route::delete('/incidents/{incident}', [IncidentController::class, 'destroy'])
            ->name('incidents.destroy');

    });

/*
|--------------------------------------------------------------------------
| Barangay Official Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active.user', 'role:official,dao'])
    ->prefix('official')
    ->name('official.')
    ->group(function () {
        Route::get('/dashboard', [RoleDashboardController::class, 'official'])
            ->name('dashboard');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/live/pdf', [ReportController::class, 'exportLivePdf'])->middleware('throttle:20,1')->name('reports.live.pdf');

        // Website-only operational modules. Legacy mobile API routes are unchanged.
        Route::controller(\App\Http\Controllers\OfficialOperationsController::class)->group(function () {
            Route::get('/roster', 'roster')->name('roster.index');
            Route::patch('/roster/duty', 'duty')->middleware('throttle:20,1')->name('roster.duty');
        });

        Route::get('/resident-complaints', [ResidentComplaintController::class, 'index'])
            ->name('resident-complaints.index');

        Route::get('/resident-complaints/{residentComplaint}', [ResidentComplaintController::class, 'show'])
            ->name('resident-complaints.show');

        Route::get('/resident-complaints/{residentComplaint}/evidence', [ResidentComplaintController::class, 'evidence'])
            ->name('resident-complaints.evidence');

        Route::post('/resident-complaints/{residentComplaint}/proofs', [ResidentComplaintController::class, 'storeProof'])
            ->name('resident-complaints.proofs.store');

        Route::patch('/resident-complaints/{residentComplaint}/status', [ResidentComplaintController::class, 'updateStatus'])
            ->name('resident-complaints.update-status');

        /* Preserve both established GET URLs without duplicate route names. */
        Route::get('/emergency-hotlines', [EmergencyModeController::class, 'index'])
            ->name('emergency-hotlines.index');

        Route::get('/emergency-mode', [EmergencyModeController::class, 'index'])
            ->name('emergency-mode.index');

        Route::post('/emergency-hotlines', [EmergencyModeController::class, 'store'])
            ->name('emergency-mode.store');

        Route::delete('/emergency-hotlines/{emergencyHotline}', [EmergencyModeController::class, 'destroy'])
            ->name('emergency-mode.destroy');

        Route::get('/map', [BarangayMapController::class, 'index'])
            ->name('map.index');

        Route::get('/announcements', [AnnouncementController::class, 'index'])
            ->name('announcements.index');
        Route::post('/announcements', [AnnouncementController::class, 'store'])
            ->name('announcements.store');
        Route::patch('/announcements/{announcement}/toggle', [AnnouncementController::class, 'toggle'])
            ->name('announcements.toggle');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
            ->name('announcements.destroy');

        Route::post('/barangays/quick-store', [IncidentController::class, 'quickStoreBarangay'])
            ->name('barangays.quick-store');

        Route::delete('/barangays/{barangayId}/quick-delete', [IncidentController::class, 'quickDeleteBarangay'])
            ->name('barangays.quick-delete');

        Route::post('/incident-categories/quick-store', [IncidentController::class, 'quickStoreCategory'])
            ->name('incident-categories.quick-store');

        Route::delete('/incident-categories/{categoryId}/quick-delete', [IncidentController::class, 'quickDeleteCategory'])
            ->name('incident-categories.quick-delete');

        Route::get('/incidents', [IncidentController::class, 'index'])
            ->name('incidents.index');

        Route::get('/incidents/create', [IncidentController::class, 'create'])
            ->name('incidents.create');

        Route::post('/incidents', [IncidentController::class, 'store'])
            ->name('incidents.store');

        Route::get('/incidents/{incident}', [IncidentController::class, 'show'])
            ->name('incidents.show');

        Route::patch('/incidents/{incident}/status', [IncidentController::class, 'updateStatus'])
            ->name('incidents.update-status');

        Route::match(['post', 'patch'], '/incidents/{incident}/escalate', [IncidentController::class, 'escalate'])
            ->name('incidents.escalate');

        Route::post('/incidents/{incident}/escalation-agencies', [IncidentController::class, 'updateEscalationAgencies'])
            ->name('incidents.agencies.update');

        Route::post('/incidents/{incident}/messages', [IncidentController::class, 'storeMessage'])
            ->name('incidents.messages.store');
    });

/*
|--------------------------------------------------------------------------
| Resident Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active.user', 'role:deru'])
    ->prefix('deru')->name('deru.')->group(function (): void {
        Route::get('/dashboard', [RoleDashboardController::class, 'official'])->name('dashboard');
        Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
        Route::get('/incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
        Route::post('/incidents', [IncidentController::class, 'store'])->name('incidents.store');
        Route::get('/incidents/{incident}', [IncidentController::class, 'show'])->name('incidents.show');
        Route::patch('/incidents/{incident}/status', [IncidentController::class, 'updateStatus'])->name('incidents.update-status');
        Route::post('/incidents/{incident}/messages', [IncidentController::class, 'storeMessage'])->name('incidents.messages.store');
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/emergency-mode', [EmergencyModeController::class, 'index'])->name('emergency-mode.index');
        Route::get('/map', [BarangayMapController::class, 'index'])->name('map.index');
        Route::get('/roster', [\App\Http\Controllers\OfficialOperationsController::class, 'roster'])->name('roster.index');
        Route::patch('/roster/duty', [\App\Http\Controllers\OfficialOperationsController::class, 'duty'])->middleware('throttle:20,1')->name('roster.duty');
        Route::match(['post', 'patch'], '/incidents/{incident}/escalate', [IncidentController::class, 'escalate'])->name('incidents.escalate');
        Route::post('/incidents/{incident}/escalation-agencies', [IncidentController::class, 'updateEscalationAgencies'])->name('incidents.agencies.update');
        Route::post('/barangays/quick-store', [IncidentController::class, 'quickStoreBarangay'])->name('barangays.quick-store');
        Route::delete('/barangays/{barangayId}/quick-delete', [IncidentController::class, 'quickDeleteBarangay'])->name('barangays.quick-delete');
        Route::post('/incident-categories/quick-store', [IncidentController::class, 'quickStoreCategory'])->name('incident-categories.quick-store');
        Route::delete('/incident-categories/{categoryId}/quick-delete', [IncidentController::class, 'quickDeleteCategory'])->name('incident-categories.quick-delete');
    });

Route::middleware(['auth', 'active.user', 'role:resident'])
    ->prefix('resident')
    ->name('resident.')
    ->group(function () {
        Route::get('/dashboard', [RoleDashboardController::class, 'resident'])
            ->name('dashboard');

        Route::get('/resident-complaints', [ResidentComplaintController::class, 'index'])
            ->name('resident-complaints.index');

        Route::get('/resident-complaints/create', [ResidentComplaintController::class, 'create'])
            ->name('resident-complaints.create');

        Route::post('/resident-complaints', [ResidentComplaintController::class, 'store'])
            ->name('resident-complaints.store');

        Route::get('/resident-complaints/{residentComplaint}', [ResidentComplaintController::class, 'show'])
            ->name('resident-complaints.show');

        Route::get('/resident-complaints/{residentComplaint}/evidence', [ResidentComplaintController::class, 'evidence'])
            ->name('resident-complaints.evidence');

        Route::get('/emergency-hotlines', [EmergencyModeController::class, 'index'])
            ->name('emergency-mode.index');

        Route::get('/announcements', [AnnouncementController::class, 'index'])
            ->name('announcements.index');

        Route::get('/incidents', [IncidentController::class, 'index'])
            ->name('incidents.index');

        Route::get('/incidents/create', [IncidentController::class, 'create'])
            ->name('incidents.create');

        Route::post('/incidents', [IncidentController::class, 'store'])
            ->name('incidents.store');

        Route::get('/incidents/{incident}', [IncidentController::class, 'show'])
            ->name('incidents.show');

        Route::post('/incidents/{incident}/messages', [IncidentController::class, 'storeMessage'])
            ->name('incidents.messages.store');
    });

if (file_exists(__DIR__.'/auth.php')) {
    require __DIR__.'/auth.php';
}

/*
| Keep the starter-kit settings routes available until their remaining views
| are intentionally retired in a separate, tested cleanup.
*/
if (file_exists(__DIR__.'/settings.php')) {
    require __DIR__.'/settings.php';
}


// Direct external links only. No feeds, scraping, or remote article content.
\Illuminate\Support\Facades\Route::middleware(['auth', 'active.user', 'role:admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        \Illuminate\Support\Facades\Route::post('/dao-external-links', [\App\Http\Controllers\DashboardDaoNewsLinksController::class, 'store'])
            ->name('dao-news-links.store');
        \Illuminate\Support\Facades\Route::delete('/dao-external-links/{id}', [\App\Http\Controllers\DashboardDaoNewsLinksController::class, 'destroy'])
            ->name('dao-news-links.destroy');
    });

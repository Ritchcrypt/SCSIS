<?php

use App\Http\Controllers\MobileEmergencyAlertController;
use App\Http\Controllers\WebsiteDistressSignalController;
use Illuminate\Support\Facades\Route;


Route::middleware(['web'])->group(function (): void {
    Route::get('/distress-signal', [
        WebsiteDistressSignalController::class,
        'create',
    ])->name('distress-signal.create');

    Route::post('/distress-signal', [
        WebsiteDistressSignalController::class,
        'store',
    ])
        ->middleware('throttle:12,1')
        ->name('distress-signal.store');
});
Route::middleware(['web', 'auth', 'active.user'])->group(function (): void {
    Route::get('/resident/mobile-sos', [WebsiteDistressSignalController::class, 'residentIndex'])
        ->middleware('role:resident')->name('resident.mobile-sos.index');

    Route::get('/admin/mobile-sos', [
        MobileEmergencyAlertController::class,
        'index',
    ])->middleware('role:admin')
        ->name('admin.mobile-sos.index');

    Route::post('/admin/mobile-sos/emergency-types', [MobileEmergencyAlertController::class, 'manageEmergencyTypes'])
        ->middleware(['role:admin', 'throttle:30,1'])->name('admin.mobile-sos.emergency-types');

    Route::get('/deru/mobile-sos', [MobileEmergencyAlertController::class, 'index'])
        ->middleware('role:deru')->name('deru.mobile-sos.index');

    Route::get('/official/mobile-sos', [
        MobileEmergencyAlertController::class,
        'index',
    ])->middleware('role:official,dao')
        ->name('official.mobile-sos.index');

    Route::get('/emergency-alerts/{emergencyAlert}', [
        MobileEmergencyAlertController::class,
        'show',
    ])->name('emergency-alerts.show');

    Route::get('/emergency-alerts/{emergencyAlert}/reporter-photo', [MobileEmergencyAlertController::class, 'reporterPhoto'])
        ->name('emergency-alerts.reporter-photo');

    Route::get('/emergency-alerts/{emergencyAlert}/live-responder', [\App\Http\Controllers\DistressLiveResponderController::class, 'show'])
        ->middleware('throttle:60,1')->name('emergency-alerts.live-responder.show');
    Route::post('/emergency-alerts/{emergencyAlert}/live-responder', [\App\Http\Controllers\DistressLiveResponderController::class, 'update'])
        ->middleware('throttle:60,1')->name('emergency-alerts.live-responder.update');

    Route::post('/emergency-alerts/{emergencyAlert}/live-reporter', [\App\Http\Controllers\DistressLiveResponderController::class, 'updateReporter'])
        ->middleware(['role:resident', 'throttle:60,1'])->name('emergency-alerts.live-reporter.update');

    Route::patch('/emergency-alerts/{emergencyAlert}/acknowledge', [
        MobileEmergencyAlertController::class,
        'acknowledge',
    ])->name('emergency-alerts.acknowledge');

    Route::patch('/emergency-alerts/{emergencyAlert}/resolve', [
        MobileEmergencyAlertController::class,
        'resolve',
    ])->name('emergency-alerts.resolve');

    /*
     * Browser forms use explicit POST action routes for deletion so the
     * responder UI does not depend on HTTP method spoofing. The existing
     * DELETE routes remain available for backwards compatibility.
     */
    Route::post('/emergency-alerts/delete-all', [
        MobileEmergencyAlertController::class,
        'destroyAll',
    ])->name('emergency-alerts.destroy-all.post');

    Route::post('/emergency-alerts/{emergencyAlert}/delete', [
        MobileEmergencyAlertController::class,
        'destroy',
    ])->name('emergency-alerts.destroy.post');

    Route::delete('/emergency-alerts', [
        MobileEmergencyAlertController::class,
        'destroyAll',
    ])->name('emergency-alerts.destroy-all');

    Route::delete('/emergency-alerts/{emergencyAlert}', [
        MobileEmergencyAlertController::class,
        'destroy',
    ])->name('emergency-alerts.destroy');
});

<?php

use App\Http\Controllers\Api\V1\EmergencyAlertManagementController;
use App\Http\Controllers\Api\V1\EmergencyDeviceController;
use App\Http\Controllers\Api\V1\EmergencySosController;
use App\Http\Middleware\EnsureApiUserIsActive;
use App\Http\Controllers\DistressLiveResponderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    /*
    | Public emergency endpoint.
    | Deliberately does not require account authentication.
    | Device enrollment is optional and is used only for trusted identity linkage.
    |
    | Resident registration is defined canonically in routes/api.php. Do not
    | duplicate that route here because both API route files are loaded by
    | bootstrap/app.php.
    */
    Route::get('/emergency/types', [EmergencySosController::class, 'types'])
        ->middleware('throttle:60,1')
        ->name('api.v1.emergency.types');

    Route::post('/emergency/sos', [EmergencySosController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('api.v1.emergency.sos');

    Route::middleware([
        'auth:sanctum',
        EnsureApiUserIsActive::class,
    ])->group(function (): void {
        Route::post('/emergency/device/enroll', [
            EmergencyDeviceController::class,
            'enroll',
        ])->name('api.v1.emergency.device.enroll');

        Route::post('/emergency/types/manage', [
            EmergencyAlertManagementController::class, 'manageEmergencyTypes',
        ])->name('api.v1.emergency.types.manage');

        Route::get('/emergency-alerts/mine', [
            EmergencyAlertManagementController::class, 'residentIndex',
        ])->name('api.v1.emergency-alerts.mine');

        Route::get('/emergency-alerts/mine/{emergencyAlert}', [
            EmergencyAlertManagementController::class, 'residentShow',
        ])->whereNumber('emergencyAlert')->name('api.v1.emergency-alerts.mine.show');

        Route::get('/emergency-alerts', [
            EmergencyAlertManagementController::class,
            'index',
        ])->name('api.v1.emergency-alerts.index');

        Route::get('/emergency-alerts/{emergencyAlert}', [
            EmergencyAlertManagementController::class,
            'show',
        ])->name('api.v1.emergency-alerts.show');

        Route::get('/emergency-alerts/{emergencyAlert}/reporter-photo', [\App\Http\Controllers\MobileEmergencyAlertController::class, 'reporterPhoto'])
            ->whereNumber('emergencyAlert')->middleware('throttle:180,1')->name('api.v1.emergency-alerts.reporter-photo');

        Route::get('/emergency-alerts/{emergencyAlert}/live-location', [DistressLiveResponderController::class, 'show'])
            ->whereNumber('emergencyAlert')->middleware('throttle:120,1');
        Route::post('/emergency-alerts/{emergencyAlert}/live-location', [DistressLiveResponderController::class, 'update'])
            ->whereNumber('emergencyAlert')->middleware('throttle:120,1');
        Route::post('/emergency-alerts/{emergencyAlert}/live-location/reporter', [DistressLiveResponderController::class, 'updateReporter'])
            ->whereNumber('emergencyAlert')->middleware('throttle:120,1');

        Route::patch('/emergency-alerts/{emergencyAlert}/acknowledge', [
            EmergencyAlertManagementController::class,
            'acknowledge',
        ])->name('api.v1.emergency-alerts.acknowledge');

        Route::patch('/emergency-alerts/{emergencyAlert}/resolve', [
            EmergencyAlertManagementController::class,
            'resolve',
        ])->name('api.v1.emergency-alerts.resolve');

        Route::delete('/emergency-alerts', [
            EmergencyAlertManagementController::class,
            'destroyAll',
        ])->name('api.v1.emergency-alerts.destroy-all');

        Route::delete('/emergency-alerts/{emergencyAlert}', [
            EmergencyAlertManagementController::class,
            'destroy',
        ])->name('api.v1.emergency-alerts.destroy');
    });
});

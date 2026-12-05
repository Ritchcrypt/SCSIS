<?php

namespace App\Http\Controllers;

use App\Services\NotificationBellService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

                'data' => $payload,

                'server_time_ms' => now()->getTimestampMs(),
                'server_time' => now()
                    ->toIso8601String(),
            ])
            ->header(
                'Cache-Control',
                'no-store, private'
            );
    }
}
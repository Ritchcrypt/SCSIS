<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Support\DaoLocationSuggestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CurrentLocationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $input = $request->validate([
            'latitude' => ['required','numeric','between:-90,90'],
            'longitude' => ['required','numeric','between:-180,180'],
            'accuracy' => ['required','numeric','gt:0','max:100000'],
            'purpose' => ['sometimes','in:announcement'],
        ]);
        $lat = (float)$input['latitude']; $lon = (float)$input['longitude']; $accuracy = (float)$input['accuracy'];
        $announcement = ($input['purpose'] ?? null) === 'announcement';
        $candidate = $announcement ? DaoLocationSuggestion::suggestForAnnouncement($lat, $lon, $accuracy) : null;
        $name = $announcement ? ($candidate['name'] ?? null) : DaoLocationSuggestion::suggest($lat, $lon, $accuracy);
        $matches = $name === null ? collect() : Barangay::query()->where('barangay_name', $name)->limit(2)->get(['id','barangay_name']);
        $match = $matches->count() === 1 ? $matches->first() : null;
        return response()->json(['data' => $match ? ['id'=>(int)$match->id,'name'=>$match->barangay_name, ...($announcement ? ['requires_confirmation' => (bool)($candidate['requires_confirmation'] ?? true)] : [])] : null])
            ->header('Cache-Control','no-store, private');
    }
}

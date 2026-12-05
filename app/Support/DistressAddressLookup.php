<?php

namespace App\Support;

use App\Models\MobileEmergencyAlert;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

final class DistressAddressLookup
{
    private static function endpoint(): ?string
    {
        $url = trim((string) config('distress_maps.private_reverse_url', ''));
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) return null;
        // Public OSM services must not receive confidential emergency coordinates.
        $host = strtolower(rtrim($parts['host'], '.'));
        if ($host === 'openstreetmap.org' || str_ends_with($host, '.openstreetmap.org') || $host === 'nominatim.osm.org' || str_ends_with($host, '.osm.org')) return null;
        return $url;
    }

    public static function enabled(): bool { return self::endpoint() !== null; }

    public static function find(MobileEmergencyAlert $alert): ?string
    {
        $reported = trim((string) ($alert->reported_location_address ?? ''));
        if ($reported !== '') return 'Reporter-provided: '.$reported;
        if ($alert->latitude === null || $alert->longitude === null) return null;
        $manual = $alert->location_source === 'manual';
        // A coarse device fix is not evidence of a particular road or barangay.
        if (!$manual && ($alert->accuracy_meters === null || $alert->accuracy_meters > 75)) return null;
        $lat = (float) $alert->latitude; $lon = (float) $alert->longitude;
        if (!is_finite($lat) || !is_finite($lon) || abs($lat) > 90 || abs($lon) > 180) return null;
        $local = self::localFind($lat, $lon);
        $url = self::endpoint();
        if (!$url) return $local;
        // Only invoked after responder authorization or private receipt ownership checks.
        $key = 'sos-private-address:'.(int) auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) return $local;
        RateLimiter::hit($key, 60);
        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout(4)->withOptions(['allow_redirects' => false])
                ->get($url, ['format' => 'jsonv2', 'lat' => $alert->latitude, 'lon' => $alert->longitude, 'zoom' => 18, 'addressdetails' => 1]);
            if (!$response->successful()) return $local;
            $name = $response->json('display_name');
            return is_string($name) && trim($name) !== '' ? 'Approximate mapped address: '.mb_substr(trim($name), 0, 500) : $local;
        } catch (\Throwable) { return $local; }
    }

    /** Local, approximate road/place lookup. No emergency coordinates leave the server. */
    public static function localFind(float $lat, float $lon): ?string
    {
        if (!is_finite($lat) || !is_finite($lon) || $lat < 11.05 || $lat > 11.85 || $lon < 122.1 || $lon > 123.2) return null;
        $path = config('distress_maps.local_index_path', storage_path('app/private/sos-road-index.ndjson'));
        if (!is_string($path) || !is_file($path) || !is_readable($path)) return null;
        $size = @filesize($path);
        if (!$size || $size > 32 * 1024 * 1024) return null;
        $handle = @fopen($path, 'rb');
        if ($handle === false) return null;
        $road = null; $roadDistance = 25.0;
        $scaleX = 111320.0 * cos(deg2rad($lat));
        $project = static function ($point) use ($lat, $lon, $scaleX): ?array {
            if (!is_array($point) || !is_numeric($point['lat'] ?? null) || !is_numeric($point['lon'] ?? null)) return null;
            return [((float) $point['lon'] - $lon) * $scaleX, ((float) $point['lat'] - $lat) * 110574.0];
        };
        try {
        while (($line = fgets($handle, 1048576)) !== false) {
            $element = json_decode($line, true);
            if (!is_array($element)) continue;
            $tags = $element['tags'] ?? [];
            $name = $tags['name'] ?? null;
            if (!is_string($name) || trim($name) === '') continue;
            $name = mb_substr(trim($name), 0, 150);
            if (($element['type'] ?? '') === 'way' && isset($tags['highway']) && is_array($element['geometry'] ?? null)) {
                $previous = null;
                foreach ($element['geometry'] as $coordinate) {
                    $point = $project($coordinate);
                    if ($point !== null && $previous !== null) {
                        [$ax, $ay] = $previous; [$bx, $by] = $point;
                        $dx = $bx - $ax; $dy = $by - $ay; $length = $dx*$dx + $dy*$dy;
                        $t = $length > 0 ? max(0.0, min(1.0, -($ax*$dx + $ay*$dy)/$length)) : 0.0;
                        $distance = hypot($ax + $t*$dx, $ay + $t*$dy);
                        if ($distance < $roadDistance) { $road = $name; $roadDistance = $distance; }
                    }
                    $previous = $point;
                }
            }
        }
        } finally { fclose($handle); }
        return $road ? 'Near '.$road.' (mapped road)' : null;
    }
}

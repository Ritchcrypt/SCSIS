<?php

namespace App\Support;

/* Approximate Dao barangay reference polygons, NOT official survey boundaries.
 * Source: https://github.com/faeldon/philippines-json-maps/blob/master/latest/geojson/municities/medres/bgysubmuns-municity-601902000.0.01.json
 * Retrieved 2026-12-09; 1% simplified WGS84, rounded to 6 decimals.
 * NAMRIA and PSA via OCHA COD-AB (CC BY-IGO): https://data.humdata.org/dataset/cod-ab-phl
 * https://creativecommons.org/licenses/by/3.0/igo/
 * The MIT License (MIT)
Copyright (c) James Faeldon
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:
The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.
THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
*/
final class DaoLocationSuggestion
{
    private const RINGS = [
        'Aganan' => [[122.70479,11.357537],[122.694991,11.358918],[122.693261,11.347445],[122.712466,11.340469],[122.710249,11.358843],[122.70479,11.357537]],
        'Agtambi' => [[122.681344,11.387834],[122.680022,11.358728],[122.685811,11.35892],[122.694991,11.358918],[122.70479,11.357537],[122.700284,11.376335],[122.688465,11.382491],[122.681344,11.387834]],
        'Agtanguay' => [[122.744133,11.40161],[122.726455,11.399852],[122.733976,11.383736],[122.742909,11.384845],[122.744133,11.40161]],
        'Balucuan' => [[122.69011,11.403301],[122.687967,11.404016],[122.67341,11.400098],[122.671121,11.393623],[122.677758,11.390871],[122.681311,11.395275],[122.69011,11.403301]],
        'Bita' => [[122.685811,11.35892],[122.680022,11.358728],[122.676491,11.360484],[122.672739,11.353764],[122.678949,11.34639],[122.685811,11.35892]],
        'Centro' => [[122.752692,11.344947],[122.7387,11.352046],[122.72761,11.335574],[122.746828,11.331737],[122.752692,11.344947]],
        'Daplas' => [[122.726455,11.399852],[122.71752,11.394243],[122.720079,11.385427],[122.7212,11.381905],[122.733976,11.383736],[122.726455,11.399852]],
        'Duyoc' => [[122.717243,11.403363],[122.722271,11.417646],[122.698491,11.415123],[122.687967,11.404016],[122.69011,11.403301],[122.6923,11.402146],[122.717243,11.403363]],
        'Ilas Sur' => [[122.7387,11.352046],[122.724995,11.364015],[122.710249,11.358843],[122.712466,11.340469],[122.72761,11.335574],[122.7387,11.352046]],
        'Lacaron' => [[122.744133,11.40161],[122.734806,11.424048],[122.722271,11.417646],[122.717243,11.403363],[122.71752,11.394243],[122.726455,11.399852],[122.744133,11.40161]],
        'Malonoy' => [[122.7212,11.381905],[122.720079,11.385427],[122.700284,11.376335],[122.70479,11.357537],[122.710249,11.358843],[122.724995,11.364015],[122.7212,11.381905]],
        'Manhoy' => [[122.676491,11.360484],[122.662316,11.365961],[122.65601,11.353395],[122.672739,11.353764],[122.676491,11.360484]],
        'Mapulang Bato' => [[122.694991,11.358918],[122.685811,11.35892],[122.678949,11.34639],[122.693261,11.347445],[122.694991,11.358918]],
        'Matagnop' => [[122.717243,11.403363],[122.6923,11.402146],[122.68744,11.392861],[122.688465,11.382491],[122.700284,11.376335],[122.720079,11.385427],[122.71752,11.394243],[122.717243,11.403363]],
        'Nasunogan' => [[122.677758,11.390871],[122.671121,11.393623],[122.665197,11.377778],[122.662316,11.365961],[122.676491,11.360484],[122.680022,11.358728],[122.681344,11.387834],[122.677758,11.390871]],
        'Poblacion Ilawod' => [[122.6923,11.402146],[122.69011,11.403301],[122.681311,11.395275],[122.68744,11.392861],[122.6923,11.402146]],
        'Poblacion Ilaya' => [[122.68744,11.392861],[122.681311,11.395275],[122.677758,11.390871],[122.681344,11.387834],[122.688465,11.382491],[122.68744,11.392861]],
        'Quinabcaban' => [[122.67341,11.400098],[122.656515,11.377601],[122.665197,11.377778],[122.671121,11.393623],[122.67341,11.400098]],
        'Quinayuya' => [[122.662316,11.365961],[122.665197,11.377778],[122.656515,11.377601],[122.646907,11.366854],[122.65601,11.353395],[122.662316,11.365961]],
        'San Agustin' => [[122.752692,11.344947],[122.744497,11.359073],[122.742909,11.384845],[122.733976,11.383736],[122.7212,11.381905],[122.724995,11.364015],[122.7387,11.352046],[122.752692,11.344947]],
    ];

    public static function suggest(float $lat, float $lon, float $accuracy): ?string
    {
        return self::resolve($lat, $lon, $accuracy, false)['name'] ?? null;
    }

    /** A candidate is not a verified location or permission to broadcast. */
    public static function suggestForAnnouncement(float $lat, float $lon, float $accuracy): ?array
    {
        return self::resolve($lat, $lon, $accuracy, true);
    }

    private static function resolve(float $lat, float $lon, float $accuracy, bool $allowApproximate): ?array
    {
        if (!is_finite($lat) || !is_finite($lon) || !is_finite($accuracy)
            || $accuracy <= 0 || $accuracy > ($allowApproximate ? 5000 : 1000) || abs($lat) > 90 || abs($lon) > 180) return null;
        $matches = [];
        $nearest = INF;
        $scaleX = 111320 * cos(deg2rad($lat));
        foreach (self::RINGS as $name => $ring) {
            $inside = false;
            for ($i = 1; $i < count($ring); $i++) {
                [$ax, $ay] = $ring[$i-1]; [$bx, $by] = $ring[$i];
                if (($ay > $lat) !== ($by > $lat) && $lon < ($bx-$ax)*($lat-$ay)/($by-$ay)+$ax) $inside = !$inside;
                $x = ($ax-$lon)*$scaleX; $y = ($ay-$lat)*110574;
                $dx = ($bx-$ax)*$scaleX; $dy = ($by-$ay)*110574;
                $length = $dx*$dx + $dy*$dy;
                $t = $length > 0 ? max(0, min(1, -($x*$dx+$y*$dy)/$length)) : 0;
                $nearest = min($nearest, hypot($x+$t*$dx,$y+$t*$dy));
            }
            if ($inside) $matches[] = $name;
        }
        // Accept a wider accuracy radius only when it stays within a single reference barangay.
        // Coarse reference data: never guess near a boundary, outside Dao or on overlap.
        if (count($matches) !== 1) return null;
        $reliable = $accuracy <= 1000 && $nearest > 200 + $accuracy;
        if (!$allowApproximate && !$reliable) return null;
        return ['name' => $matches[0], 'requires_confirmation' => !$reliable || $accuracy > 75];
    }
}

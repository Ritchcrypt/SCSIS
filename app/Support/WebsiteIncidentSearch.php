<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

final class WebsiteIncidentSearch
{
    // Called only inside the existing grouped search condition, after owner filtering.
    public static function addColumns($query, string $pattern): void
    {
        foreach (['incident_code', 'title', 'description', 'map_location_name', 'location_address', 'address', 'status'] as $column) {
            if (Schema::hasColumn('incidents', $column)) {
                SqlLikePattern::orWhereContains($query, 'incidents.'.$column, $pattern);
            }
        }
        $query->orWhereRaw("CAST(incidents.id AS CHAR) LIKE ? ESCAPE '!'", [$pattern]);
        // Accept the short displayed reference and the earlier #ID format.
        if (preg_match('/^%(?:#|INC-)([0-9]{1,18})%$/Di', $pattern, $matches)) {
            $query->orWhere('incidents.id', '=', $matches[1]);
        }
        if (Schema::hasColumn('incidents', 'priority')) {
            $query->orWhere(function ($severity) use ($pattern) {
                if (Schema::hasColumn('incidents', 'severity_needs_assessment')) {
                    $severity->where(function ($q) {
                        $q->where('incidents.severity_needs_assessment', false)->orWhereNull('incidents.severity_needs_assessment');
                    });
                }
                SqlLikePattern::whereContains($severity, 'incidents.priority', $pattern);
            });
        }
        if (Schema::hasColumn('incidents', 'severity_needs_assessment') &&
            (str_contains('pending assessment', strtolower(trim($pattern, '%'))) || str_contains('unassessed', strtolower(trim($pattern, '%'))))) {
            $query->orWhere('incidents.severity_needs_assessment', true);
        }
        $query->orWhereHas('location', function ($location) use ($pattern) {
            SqlLikePattern::whereContains($location, 'location_address', $pattern);
            if (Schema::hasColumn('gps_locations', 'purok')) {
                SqlLikePattern::orWhereContains($location, 'purok', $pattern);
            }
        });
        $columns = [];
        foreach (['reported_at', 'incident_datetime', 'created_at'] as $column) {
            if (Schema::hasColumn('incidents', $column)) $columns[] = 'incidents.'.$column;
        }
        if (!$columns) return;
        $date = count($columns) > 1 ? 'COALESCE('.implode(', ', $columns).')' : $columns[0];
        $query->orWhereRaw("CAST($date AS CHAR) LIKE ? ESCAPE '!'", [$pattern]);
        // Static SQL formats; all user-supplied search text remains bound.
        $driver = $query->getModel()->getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach (['%b %d, %Y', '%b %d, %Y %h:%i %p', '%h:%i %p', '%M %d, %Y'] as $format) {
                $query->orWhereRaw("LOWER(DATE_FORMAT($date, ?)) LIKE ? ESCAPE '!'", [$format, strtolower($pattern)]);
            }
        } elseif ($driver === 'sqlite') {
            $month = "substr('JanFebMarAprMayJunJulAugSepOctNovDec', (CAST(strftime('%m', $date) AS INTEGER)-1)*3+1, 3)";
            $day = "strftime('%d, %Y', $date)";
            $time = "printf('%02d:%s %s', ((CAST(strftime('%H', $date) AS INTEGER)+11)%12)+1, strftime('%M', $date), CASE WHEN CAST(strftime('%H', $date) AS INTEGER)<12 THEN 'AM' ELSE 'PM' END)";
            foreach (["$month || ' ' || $day", "$month || ' ' || $day || ' ' || $time", $time] as $expression) {
                $query->orWhereRaw("LOWER($expression) LIKE ? ESCAPE '!'", [strtolower($pattern)]);
            }
        }
    }
}

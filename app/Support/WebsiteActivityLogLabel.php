<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Str;

/** Presentation only: preserve immutable event identifiers and stored audit data. */
final class WebsiteActivityLogLabel
{
    public static function event(string $event): string
    {
        return match ($event) {
            'incident.agency_directory_updated' => 'Escalation Agencies Updated',
            default => Str::headline(str_replace('.', ' ', $event)),
        };
    }

    public static function description(ActivityLog $log): ?string
    {
        return $log->event === 'incident.agency_directory_updated'
            ? null
            : $log->description;
    }
    /** Format only the controller's already-redacted display metadata. */
    public static function detailRows(array $metadata): array
    {
        $rows = ['activity' => [], 'technical' => []];
        self::appendRows($metadata, $rows);

        return $rows;
    }

    private static function appendRows(array $metadata, array &$rows, string $prefix = '', bool $technical = false): void
    {
        foreach ($metadata as $key => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $rawKey = (string) $key;
            $label = match ($rawKey) {
                'id' => 'ID',
                'ip_address' => 'IP Address',
                'identifier_hash' => 'Identifier Hash',
                default => preg_replace('/\bId\b/', 'ID', Str::headline(str_replace('.', ' ', $rawKey))),
            };
            if (is_int($key)) {
                $label = 'Item '.($key + 1);
            }
            $label = $prefix === '' ? $label : $prefix.' / '.$label;
            $isTechnical = $technical || preg_match('/(?:^|[_.-])(?:hash|fingerprint)(?:$|[_.-])/i', $rawKey) === 1;

            if (is_array($value)) {
                self::appendRows($value, $rows, $label, $isTechnical);
                continue;
            }

            if (! is_scalar($value)) {
                continue;
            }

            $display = is_bool($value) ? ($value ? 'Yes' : 'No') : (string) $value;
            if ($rawKey === 'action') {
                $display = match ($display) {
                    'add' => 'Added',
                    'remove' => 'Removed',
                    'update' => 'Updated',
                    default => $display,
                };
            }
            if (in_array($rawKey, ['role', 'actor_role', 'target_role', 'old_role', 'new_role'], true)
                && in_array(strtolower($display), ['admin', 'official', 'resident', 'tanod', 'dao'], true)) {
                $display = WebsiteRoleLabel::format($display);
            }

            $rows[$isTechnical ? 'technical' : 'activity'][] = ['label' => $label, 'value' => $display];
        }
    }
}

<?php

namespace App\Support;

use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class WebsiteIncidentActionState
{
    public static function revision(Incident $incident): string
    {
        $history = Schema::hasTable('incident_status_history') ? $incident->statusHistory()->max('id') : null;
        $escalation = Schema::hasTable('incident_escalations') ? $incident->escalations()->max('id') : null;
        return hash('sha256', json_encode([
            (int) $incident->id, (int) $incident->status_id,
            $incident->assigned_to === null ? null : (int) $incident->assigned_to,
            (string) $incident->priority, (bool) $incident->severity_needs_assessment,
            (int) $history, (int) $escalation,
        ], JSON_THROW_ON_ERROR));
    }

    public static function sameRemark(string $remark, ?string $stored): bool
    {
        $stored = trim((string) $stored);
        return $remark === $stored || str_starts_with($stored, $remark."\n\n[Website response snapshot]\n");
    }

    public static function displayRemarks(?string $stored): string
    {
        return trim((string) preg_replace('/^\[Website response snapshot\][ \t]*\r?\n(?=Response official:)/m', '', (string) $stored));
    }

    public static function historyRemarks(Incident $incident, string $remark): string
    {
        $official = $incident->assigned_to === null
            ? 'Unassigned'
            : ($incident->assignedTanod()->with('user')->first()?->user?->name ?? 'Official #'.$incident->assigned_to);
        $snapshot = "[Website response snapshot]\nResponse official: ".$official."\nAssessed severity: ".$incident->severity_label;
        return $remark === '' ? $snapshot : $remark."\n\n".$snapshot;
    }

    public static function assertCurrent(Request $request, Incident $incident): void
    {
        // Preserve compatibility with existing callers that predate the website revision field.
        if (! $request->has('tn_incident_revision')) return;
        $revision = $request->input('tn_incident_revision');
        if (! is_string($revision) || ! hash_equals(self::revision($incident), $revision)) {
            throw ValidationException::withMessages(['tn_incident_revision' => 'The incident changed since this form was opened. Review its latest saved state and submit again if needed.']);
        }
    }
}

<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class WebsiteEscalationAgencies
{
    public const DEFAULTS = ['PNP', 'BFP', 'MDRRMO', 'DSWD', 'DOH', 'Red Cross', 'Municipal Government'];
    public static function ready(): bool { return Schema::hasTable('website_escalation_agencies'); }
    public static function presetsReady(): bool
    {
        return self::ready() && Schema::hasColumns('website_escalation_agencies', ['reason_title', 'reason_description']);
    }

    public static function reasonOptions(): array
    {
        $options = (array) config('website_response_presets.escalations', []);
        if (! self::presetsReady()) return $options;
        $rows = DB::table('website_escalation_agencies')->where('is_active', true)
            ->whereNotNull('reason_title')->whereNotNull('reason_description')->orderBy('name')->get(['name','reason_title','reason_description']);
        foreach ($rows as $row) {
            $options[$row->name.' — '.$row->reason_title] = $row->reason_description;
        }
        return $options;
    }

    /** Map an active agency to its exact existing reason-option value. */
    public static function agencyReasonValues(): array
    {
        $generic = (array) config('website_response_presets.escalations', []);
        $defaults = [
            'PNP'=>'Law enforcement assistance', 'BFP'=>'Fire or hazardous conditions',
            'MDRRMO'=>'Disaster coordination', 'DSWD'=>'Social welfare assistance',
            'DOH'=>'Medical or rescue assistance', 'Red Cross'=>'Medical or rescue assistance',
            'Municipal Government'=>'Inter-agency coordination',
        ];
        $result = [];
        foreach (self::options() as $name => $label) {
            $title = $defaults[$name] ?? 'Additional response resources';
            $description = $generic[$title] ?? 'Appropriate response assessment and assistance are requested.';
            $result[$name] = $title.': '.$description;
        }
        if (self::presetsReady()) {
            $rows = DB::table('website_escalation_agencies')->where('is_active', true)
                ->whereNotNull('reason_title')->whereNotNull('reason_description')->get(['name','reason_title','reason_description']);
            foreach ($rows as $row) {
                if (trim((string) $row->reason_title) !== '' && trim((string) $row->reason_description) !== '') {
                    $result[$row->name] = $row->name.' — '.$row->reason_title.': '.$row->reason_description;
                }
            }
        }
        return $result;
    }

    public static function options(): array
    {
        $names = self::ready()
            ? DB::table('website_escalation_agencies')->where('is_active', true)->orderBy('name')->pluck('name')->all()
            : self::DEFAULTS;
        return array_combine($names, $names);
    }
}

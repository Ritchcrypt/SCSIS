<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class WebsiteEmergencyTypes
{
    public const TABLE = 'website_emergency_types';
    private const DEFAULTS = [
        'medical' => 'Medical emergency',
        'fire' => 'Fire',
        'accident' => 'Accident / injury',
        'crime' => 'Crime / immediate threat',
        'flood' => 'Flood / natural disaster',
        'rescue' => 'Rescue / trapped person',
        'other' => 'Other emergency',
    ];

    public static function available(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    public static function options(): array
    {
        $options = self::DEFAULTS;
        if (self::available()) {
            foreach (DB::table(self::TABLE)->orderBy('id')->get() as $row) {
                if ($row->is_active) $options[$row->type_key] = $row->label;
                else unset($options[$row->type_key]);
            }
        }
        return $options;
    }

    public static function add(string $label): string
    {
        $label = trim(preg_replace('/\s+/u', ' ', $label));
        if ($label === '') throw ValidationException::withMessages(['type_label'=>'Enter an emergency type.']);
        $key = 'custom-'.substr(hash('sha256', mb_strtolower($label)), 0, 24);
        foreach (self::DEFAULTS as $defaultKey => $defaultLabel) {
            if (mb_strtolower($label) === mb_strtolower($defaultLabel)) { $key = $defaultKey; $label = $defaultLabel; break; }
        }
        DB::table(self::TABLE)->upsert([['type_key'=>$key,'label'=>$label,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]], ['type_key'], ['label','is_active','updated_at']);
        return $key;
    }

    public static function remove(string $key): string
    {
        $label = self::options()[$key] ?? null;
        if ($label === null) throw ValidationException::withMessages(['type_key'=>'This emergency type is no longer available.']);
        DB::table(self::TABLE)->upsert([['type_key'=>$key,'label'=>$label,'is_active'=>false,'created_at'=>now(),'updated_at'=>now()]], ['type_key'], ['is_active','updated_at']);
        return $label;
    }
}

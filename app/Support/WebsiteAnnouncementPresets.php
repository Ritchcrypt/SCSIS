<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class WebsiteAnnouncementPresets
{
    public const TABLE = 'website_announcement_presets';

    public static function options(): array
    {
        $options = [];
        foreach (config('website_response_presets.announcements', []) as $preset) {
            $key = 'default-' . substr(hash('sha256', $preset['title']), 0, 24);
            $options[$key] = $preset;
        }
        if (Schema::hasTable(self::TABLE)) {
            foreach (DB::table(self::TABLE)->orderBy('id')->get() as $row) {
                if (!$row->is_active) { unset($options[$row->preset_key]); continue; }
                $options[$row->preset_key] = ['label'=>$row->title, 'title'=>$row->title, 'content'=>$row->content, 'category'=>$row->category, 'quick_enabled'=>(bool) ($row->quick_enabled ?? false), 'quick_icon'=>$row->quick_icon ?? 'warning'];
            }
        }
        return $options;
    }

    public static function save(string $title, string $content, ?bool $quickEnabled = null, ?string $quickIcon = null): string
    {
        $title = trim($title); $content = trim($content);
        if ($title === '' || $content === '') throw ValidationException::withMessages(['preset_title'=>'Enter an announcement name and description.']);
        $key = 'custom-' . substr(hash('sha256', mb_strtolower($title)), 0, 24);
        $row = ['preset_key'=>$key, 'title'=>$title, 'content'=>$content, 'category'=>'general', 'is_active'=>true, 'created_at'=>now(), 'updated_at'=>now()];
        $updates = ['title','content','is_active','updated_at'];
        if ($quickEnabled !== null || $quickIcon !== null) {
            if (!Schema::hasColumn(self::TABLE, 'quick_enabled') || !Schema::hasColumn(self::TABLE, 'quick_icon')) {
                throw ValidationException::withMessages(['preset_title'=>'Quick template storage is not ready. Apply the quick template migration first.']);
            }
            $icon = $quickIcon ?? 'warning';
            if (!array_key_exists($icon, QuickEmergencyAnnouncements::ICONS)) throw ValidationException::withMessages(['quick_icon'=>'Select an available icon.']);
            $row['quick_enabled'] = $quickEnabled ?? false;
            $row['quick_icon'] = $icon;
            $updates[] = 'quick_enabled'; $updates[] = 'quick_icon';
        }
        $existingQuick = $row['quick_enabled'] ?? (Schema::hasColumn(self::TABLE, 'quick_enabled') && DB::table(self::TABLE)->where('preset_key', $key)->value('quick_enabled'));
        if ($existingQuick && (mb_strlen($title) > 80 || mb_strlen($content) > 650)) {
            throw ValidationException::withMessages(['preset_content'=>'Quick templates allow up to 80 title characters and 650 message characters.']);
        }
        DB::table(self::TABLE)->upsert([$row], ['preset_key'], $updates);
        return $key;
    }

    public static function remove(string $key): void
    {
        $preset = self::options()[$key] ?? null;
        if (!$preset) throw ValidationException::withMessages(['preset_key'=>'This announcement template is no longer available.']);
        DB::table(self::TABLE)->upsert([['preset_key'=>$key,'title'=>$preset['title'],'content'=>$preset['content'],'category'=>$preset['category'],'is_active'=>false,'created_at'=>now(),'updated_at'=>now()]], ['preset_key'], ['is_active','updated_at']);
    }

    public static function postingDefaults(string $key): array
    {
        if ($key === 'custom') return ['category'=>'general','priority'=>'normal'];
        $preset = self::options()[$key] ?? null;
        if (!$preset) throw ValidationException::withMessages(['announcement_preset_key'=>'Choose an available announcement.']);
        // Calamity is an explicit delivery mode, not an implicit property of a template.
        $category = in_array($preset['category'], ['calamity','emergency'], true) ? 'advisory' : $preset['category'];
        return ['title'=>$preset['title'],'category'=>$category,'priority'=>$category === 'advisory' ? 'important' : 'normal'];
    }
}

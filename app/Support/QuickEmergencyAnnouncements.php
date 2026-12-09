<?php

namespace App\Support;

final class QuickEmergencyAnnouncements
{
    public const OPTIONS = [
        'quick-fire' => ['label' => 'Fire', 'title' => 'Fire Emergency Alert', 'content' => 'A fire emergency has been reported in your registered barangay. Keep away from affected areas, evacuate if instructed, and follow emergency responders.'],
        'quick-flood' => ['label' => 'Flood', 'title' => 'Flood Emergency Alert', 'content' => 'A flood emergency has been reported in your registered barangay. Move to safer higher ground if needed, avoid floodwater, and follow local responders.'],
        'quick-typhoon' => ['label' => 'Typhoon', 'title' => 'Typhoon Emergency Alert', 'content' => 'A severe weather emergency has been reported in your registered barangay. Seek safe shelter, avoid unnecessary travel, and follow official weather and evacuation instructions.'],
        'quick-earthquake' => ['label' => 'Earthquake', 'title' => 'Earthquake Emergency Alert', 'content' => 'An earthquake emergency has been reported in your registered barangay. If shaking continues, drop, cover and hold on. Avoid damaged structures and follow responders.'],
        'quick-medical' => ['label' => 'Medical', 'title' => 'Medical Emergency Alert', 'content' => 'A medical emergency has been reported in your registered barangay. Keep access routes clear for responders and follow official instructions.'],
        'quick-other' => ['label' => 'Other Emergency', 'title' => 'Emergency Alert', 'content' => 'An emergency has been reported in your registered barangay. Stay alert, avoid affected areas, and follow instructions from emergency responders.'],
    ];
    public const ICONS = ['fire' => 'Fire', 'flood' => 'Water / Flood', 'wind' => 'Wind / Typhoon', 'quake' => 'Earthquake', 'medical' => 'Medical', 'warning' => 'Warning', 'bolt' => 'Power outage', 'road' => 'Road hazard', 'shield' => 'Security', 'home' => 'Evacuation', 'cloud' => 'Severe weather', 'bell' => 'General alert', 'truck' => 'Transport', 'tree' => 'Fallen tree'];
    public const ICON_PATHS = ['fire' => 'M12 22c-4 0-7-3-7-7 0-3 2-5 4-7 0 3 1 4 2 4 2-3 3-6 2-10 4 3 6 7 6 12 0 5-3 8-7 8Z', 'flood' => 'M2 7c3 0 3-3 6-3s3 3 6 3 3-3 6-3M2 12c3 0 3-3 6-3s3 3 6 3 3-3 6-3M2 17c3 0 3-3 6-3s3 3 6 3 3-3 6-3', 'wind' => 'M3 8h12a3 3 0 1 0-3-3M2 12h18a2 2 0 1 1-2 2M4 17h10a2 2 0 1 1-2 2', 'quake' => 'M2 12h5l3-8 4 16 3-8h5', 'medical' => 'M9 3h6v6h6v6h-6v6H9v-6H3V9h6z', 'warning' => 'M12 3 2 21h20L12 3Zm0 6v5m0 3v1', 'bolt' => 'M13 2 4 14h7l-1 8 10-12h-7z', 'road' => 'M7 3 3 21m14-18 4 18M12 3v4m0 3v4m0 3v4', 'shield' => 'M12 3 3 7v5c0 5 4 8 9 10 5-2 9-5 9-10V7z', 'home' => 'M2 11 12 2l10 9M5 10v11h14V10M10 21v-7h4v7', 'cloud' => 'M5 17a4 4 0 0 1 0-8 7 7 0 0 1 13-1 5 5 0 0 1 0 10H5', 'bell' => 'M5 17h14l-2-4V8a5 5 0 0 0-10 0v5zM10 21h4', 'truck' => 'M2 5h13v13H2zM15 10h4l3 4v4h-7M5 18a2 2 0 1 0 4 0M17 18a2 2 0 1 0 4 0', 'tree' => 'M12 2 5 11h3l-5 6h18l-5-6h3zM12 17v5'];
    public const MAX_SELECTION = 6;
    public const DEFAULT_ICONS = ['quick-fire'=>'fire','quick-flood'=>'flood','quick-typhoon'=>'wind','quick-earthquake'=>'quake','quick-medical'=>'medical','quick-other'=>'warning'];

    public static function options(): array
    {
        $options = self::OPTIONS;
        foreach ($options as $key => &$option) $option['icon'] = self::DEFAULT_ICONS[$key];
        unset($option);
        foreach (WebsiteAnnouncementPresets::options() as $key => $preset) {
            if (!empty($preset['quick_enabled'])) {
                $options[$key] = ['label'=>$preset['title'], 'title'=>$preset['title'], 'content'=>$preset['content'], 'icon'=>$preset['quick_icon'] ?? 'warning'];
            }
        }
        return $options;
    }

    public static function compose(array $keys): array
    {
        $options = self::options();
        $selected = [];
        foreach ($keys as $key) {
            if (!isset($options[$key])) throw \Illuminate\Validation\ValidationException::withMessages(['quick_announcement_keys'=>'An emergency template is no longer available. Refresh and select again.']);
            $selected[] = $options[$key];
        }
        if (count($selected) === 1) return ['title'=>$selected[0]['title'], 'content'=>$selected[0]['content']];
        return ['title'=>'Combined Emergency Alert', 'content'=>implode("\n\n", array_map(fn ($item) => $item['title'] . ":\n" . $item['content'], $selected))];
    }
}

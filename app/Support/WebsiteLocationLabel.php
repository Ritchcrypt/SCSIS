<?php

namespace App\Support;

final class WebsiteLocationLabel
{
    public static function display(mixed $value, string $fallback = 'Location pinned'): string
    {
        if (! is_scalar($value)) return $fallback;
        $label = trim((string) $value);
        // The website previously appended decimal GPS pairs to otherwise useful labels.
        $pair = '[+-]?\d{1,3}\.\d+\s*,\s*[+-]?\d{1,3}\.\d+';
        $label = preg_replace('/\s*\(\s*'.$pair.'\s*\)\s*/u', ' ', $label) ?? $label;
        $label = preg_replace('/(?<![\d.])'.$pair.'(?![\d.])/u', '', $label) ?? $label;
        $label = trim($label, " \t\n\r\0\x0B,;:-");
        return $label !== '' ? $label : $fallback;
    }
}

<?php

namespace App\Support;

/** Website presentation only; never use this value for authorization or persistence. */
final class WebsiteRoleLabel
{
    public static function format(?string $role): string
    {
        return match (strtolower(trim((string) $role))) {
            'admin' => 'Admin',
            'deru' => 'DERU',
            'tanod' => 'Retired account',
            default => ucfirst((string) $role),
        };
    }
}

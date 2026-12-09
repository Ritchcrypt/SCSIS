<?php

namespace Tests\Unit;

use App\Support\WebsiteRoleLabel;
use PHPUnit\Framework\TestCase;

final class WebsiteRoleLabelTest extends TestCase
{
    public function test_admin_role_is_displayed_as_deru(): void
    {
        foreach (['admin', 'Admin', 'ADMIN', ' admin '] as $role) {
            self::assertSame('Admin', WebsiteRoleLabel::format($role));
        }
    }

    public function test_active_labels_and_retired_role_label(): void
    {
        foreach (['official' => 'Official', 'tanod' => 'Retired account', 'resident' => 'Resident', 'dao' => 'Dao', 'User' => 'User', 'staff' => 'Staff'] as $role => $label) {
            self::assertSame($label, WebsiteRoleLabel::format($role));
        }
        self::assertSame('', WebsiteRoleLabel::format(null));
    }
}

<?php

namespace Tests\Unit;

use App\Support\WebsiteRoleLabel;
use PHPUnit\Framework\TestCase;

final class WebsiteRoleLabelTest extends TestCase
{
    public function test_admin_role_is_displayed_as_deru(): void
    {
        foreach (['admin', 'Admin', 'ADMIN', ' admin '] as $role) {
            self::assertSame('DERU', WebsiteRoleLabel::format($role));
        }
    }

    public function test_other_role_labels_remain_unchanged(): void
    {
        foreach (['official' => 'Official', 'tanod' => 'Tanod', 'resident' => 'Resident', 'dao' => 'Dao', 'User' => 'User', 'staff' => 'Staff'] as $role => $label) {
            self::assertSame($label, WebsiteRoleLabel::format($role));
        }
        self::assertSame('', WebsiteRoleLabel::format(null));
    }
}

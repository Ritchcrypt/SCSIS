<?php

namespace Tests\Unit;

use App\Support\WebsiteLocationLabel;
use PHPUnit\Framework\TestCase;

final class WebsiteLocationLabelTest extends TestCase
{
    public function test_only_displayed_gps_pairs_are_removed(): void
    {
        $this->assertSame('Duyoc, Dao, Capiz', WebsiteLocationLabel::display('Duyoc, Dao, Capiz (11.4141560, 122.7035471)'));
        $this->assertSame('Location pinned', WebsiteLocationLabel::display('11.414156, 122.703547'));
        $this->assertSame('House 42, Main Street', WebsiteLocationLabel::display('House 42, Main Street'));
        $this->assertSame('Location pinned', WebsiteLocationLabel::display(null));
    }
}

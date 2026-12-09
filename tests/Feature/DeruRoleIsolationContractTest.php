<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Incident;
use App\Policies\IncidentPolicy;
use App\Policies\UserPolicy;
use App\Support\WebsiteRoleLabel;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class DeruRoleIsolationContractTest extends TestCase
{
    public function test_deru_is_not_admin_official_or_legacy_tanod(): void
    {
        $deru = new User(['role'=>'deru', 'is_active'=>true]);
        $this->assertTrue($deru->isDeru());
        $this->assertFalse($deru->isAdmin());
        $this->assertFalse($deru->isOfficial());
        $this->assertFalse($deru->isTanod());
        $this->assertSame('Admin', WebsiteRoleLabel::format('admin'));
        $this->assertSame('DERU', WebsiteRoleLabel::format('deru'));
        $this->assertSame('Retired account', WebsiteRoleLabel::format('tanod'));
        $policy = new IncidentPolicy();
        $incident = new Incident();
        $this->assertTrue($policy->view($deru, $incident));
        $this->assertTrue($policy->update($deru, $incident));
        $this->assertTrue($policy->addMessage($deru, $incident));
        $this->assertFalse($policy->assign($deru, $incident));
        $this->assertFalse($policy->delete($deru, $incident));
        $this->assertTrue($policy->escalate($deru, $incident));
        $this->assertTrue($policy->create($deru));
        $announcementPolicy = new \App\Policies\AnnouncementPolicy();
        $announcement = new \App\Models\Announcement();
        $this->assertFalse($announcementPolicy->create($deru));
        $this->assertFalse($announcementPolicy->update($deru, $announcement));
        $this->assertFalse($announcementPolicy->delete($deru, $announcement));
        $this->assertFalse((new UserPolicy())->viewAny($deru));
        $this->assertFalse((new UserPolicy())->create($deru));
    }

    public function test_deru_routes_are_separate_and_limited(): void
    {
        foreach (['dashboard','incidents.index','incidents.create','incidents.store','incidents.show','incidents.update-status','incidents.messages.store','mobile-sos.index','announcements.index','emergency-mode.index','roster.index','roster.duty','map.index','incidents.escalate','incidents.agencies.update'] as $suffix) {
            $route = Route::getRoutes()->getByName('deru.'.$suffix);
            $this->assertNotNull($route);
            $this->assertContains('role:deru', $route->gatherMiddleware());
        }
        foreach (['users.index','incidents.destroy','announcements.destroy','announcements.edit','announcements.update','announcements.store','emergency-mode.store','emergency-mode.destroy','reports.index','system-branding.edit'] as $suffix) {
            $this->assertFalse(Route::has('deru.'.$suffix));
        }
    }
}

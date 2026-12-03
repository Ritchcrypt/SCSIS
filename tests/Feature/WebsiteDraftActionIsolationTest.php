<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebsiteDraftActionIsolationTest extends TestCase
{
    public function test_draft_recovery_never_opens_the_announcement_modal(): void
    {
        $draft = file_get_contents(resource_path('views/components/website-form-drafts.blade.php'));
        $this->assertStringNotContainsString("state.form.closest('#announcementModal')", $draft);
        $this->assertStringContainsString('tn:draft-restored', $draft);
        $this->assertStringContainsString('el.files = transfer.files', $draft);
        $this->assertStringContainsString('submitter.form !== form', $draft);
        $this->assertStringContainsString('form.requestSubmit(submitter || undefined)', $draft);
        $announcement = file_get_contents(resource_path('views/announcements/index.blade.php'));
        $this->assertStringContainsString("old('_tn_announcement_form') === 'create'", $announcement);
        $this->assertStringContainsString('name="_tn_announcement_form" value="create"', $announcement);
        $this->assertStringContainsString('data-tn-no-draft', $announcement);
        $this->assertStringContainsString("@method('DELETE')", $announcement);
    }

    public function test_known_action_labels_no_longer_have_decorative_plus_prefixes(): void
    {
        foreach ([
            'announcements/index.blade.php' => '+ Post Announcement',
            'incidents/create.blade.php' => '+ Add Category',
            'admin/users/index.blade.php' => '+ Add User',
            'emergency-mode/index.blade.php' => '+ Add Hotline',
            'incidents/index.blade.php' => '<span class="mr-2">+</span>',
        ] as $file => $label) {
            $this->assertStringNotContainsString($label, file_get_contents(resource_path('views/'.$file)));
        }
        $this->assertStringNotContainsString('+ Add Barangay', file_get_contents(resource_path('views/incidents/create.blade.php')));
    }
}

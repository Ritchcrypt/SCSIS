<?php

namespace Tests\Feature\Auth;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ResidentSignupBarangaySelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_renders_available_barangays(): void
    {
        $barangay = Barangay::query()->firstOrCreate(
            ['barangay_name' => 'Agtambi'],
            ['location' => 'Dao, Capiz']
        );

        $this->get('/register')
            ->assertOk()
            ->assertSee('Barangay of Residence')
            ->assertSee('role="combobox"', false)
            ->assertSee('aria-controls="signup-barangay-options"', false)
            ->assertSee('role="listbox"', false)
            ->assertSee('role="option"', false)
            ->assertSee('Agtambi')
            ->assertDontSee('Search barangay')
            ->assertDontSee('id="barangay_search"', false)
            ->assertDontSee('wire:model="barangay_id"', false);
    }

    public function test_signup_rejects_missing_barangay_and_creates_no_account(): void
    {
        $this->validRegistration('missing.barangay@example.com')
            ->set('barangay_id', '')
            ->call('register')
            ->assertHasErrors(['barangay_id' => 'required']);

        $this->assertDatabaseMissing('users', [
            'email' => 'missing.barangay@example.com',
        ]);
    }

    public function test_signup_rejects_unknown_barangay_and_creates_no_account(): void
    {
        $this->validRegistration('invalid.barangay@example.com')
            ->set('barangay_id', '999999999')
            ->call('register')
            ->assertHasErrors(['barangay_id' => 'exists']);

        $this->assertDatabaseMissing('users', [
            'email' => 'invalid.barangay@example.com',
        ]);
    }

    public function test_signup_excludes_non_dao_barangay_even_if_it_exists(): void
    {
        $outside = Barangay::query()->create(['barangay_name' => 'Outside Dao Test', 'location' => 'Elsewhere']);
        $this->get('/register')->assertOk()->assertDontSee('Outside Dao Test');
        $this->validRegistration('outside.dao@example.com')
            ->set('barangay_id', (string) $outside->id)
            ->call('register')->assertHasErrors(['barangay_id' => 'exists']);
        $this->assertDatabaseMissing('users', ['email' => 'outside.dao@example.com']);
    }

    private function validRegistration(string $email)
    {
        return Volt::test('auth.register')
            ->set('name', 'Signup Barangay Resident')
            ->set('email', $email)
            ->set('contact_number', '09123456789')
            ->set('address', 'Dao, Capiz')
            ->set('date_of_birth', now()->subYears(25)->toDateString())
            ->set('password', 'TabangNow#2026Secure')
            ->set('password_confirmation', 'TabangNow#2026Secure');
    }
}

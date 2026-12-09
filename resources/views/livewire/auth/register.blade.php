<?php

use App\Models\Barangay;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\DaoBarangays;
use Illuminate\Validation\Rule;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $name = '';

    public string $email = '';

public string $contact_number = '';

public string $address = '';

public string $barangay_id = '';

public string $date_of_birth = '';

public string $password = '';

    public string $password_confirmation = '';

    /**
     * Provide the current barangay list to the public registration view.
     */
    public function with(): array
    {
        return [
            'barangays' => Barangay::query()
                ->whereIn('barangay_name', DaoBarangays::names())
                ->orderBy('barangay_name')
                ->get(['id', 'barangay_name']),
        ];
    }

    /**
     * Register a new resident account.
     */
    public function register(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Normalize user-supplied values
        |--------------------------------------------------------------------------
        */

        $this->name = trim($this->name);
$this->email = Str::lower(trim($this->email));

$this->contact_number = (string) preg_replace(
    '/[\s\-\(\)]+/',
    '',
    trim($this->contact_number)
);

/*
|--------------------------------------------------------------------------
| Philippine mobile-number normalisation
|--------------------------------------------------------------------------
|
| Accepts +639XXXXXXXXX from the form and stores it consistently as
| 09XXXXXXXXX.
|
*/

if (Str::startsWith($this->contact_number, '+63')) {
    $this->contact_number = '0' . substr($this->contact_number, 3);
}

$this->address = (string) preg_replace(
    '/\s+/',
    ' ',
    trim($this->address)
);

        /*
        |--------------------------------------------------------------------------
        | Registration throttling
        |--------------------------------------------------------------------------
        |
        | Limits successful account creation from the same IP address.
        |
        */

        $this->validateResidentAge();

        $this->ensureIsNotRateLimited();

        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email',
            ],

                'contact_number' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
            ],

                'address' => [
                'required',
                'string',
                'max:500',
            ],

                'barangay_id' => [
                'required',
                'integer',
                Rule::exists('barangays', 'id')->whereIn('barangay_name', DaoBarangays::names()),
            ],

                'password' => [
                'required',
                'string',
                'confirmed',
                Rules\Password::defaults(),
            ],
        
            ], [
                'contact_number.required' => 'Contact number is required.',
                'contact_number.regex' => 'Enter a valid Philippine mobile number, such as 09123456789.',
                'address.required' => 'Complete address is required.',
                'address.max' => 'Address must not exceed 500 characters.',
                'barangay_id.required' => 'Select your barangay of residence.',
                'barangay_id.exists' => 'Choose a valid barangay from the list.',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Force safe account properties
        |--------------------------------------------------------------------------
        |
        | Public users cannot select their own role or activation status.
        |
        */

        $user = User::query()->create([
    'name' => $validated['name'],
    'email' => $validated['email'],
    'contact_number' => $validated['contact_number'],
    'address' => $validated['address'],
    'barangay_id' => (int) $validated['barangay_id'],
    'date_of_birth' => $this->date_of_birth,
    // Web registration records submission of a declared DOB, not ID verification.
    'age_attested_at' => now(),
    'password' => Hash::make($validated['password']),
    'role' => 'resident',
    'is_active' => false,
    'registration_review_status' => 'pending',
    'status' => false,
]);

        /*
        |--------------------------------------------------------------------------
        | Notify administrators
        |--------------------------------------------------------------------------
        |
        | Every active administrator receives a notification that a new resident
        | account is awaiting approval.
        |
        */

        if (
            Schema::hasTable('notifications')
            && Schema::hasColumn('notifications', 'user_id')
        ) {
            $adminIds = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->pluck('id');

            foreach ($adminIds as $adminId) {
                $notification = new UserNotification();

                $notification->forceFill([
                    'user_id' => $adminId,
                    'type' => 'user_registration',
                    'source_id' => $user->id,
                    'title' => 'New resident registration',
                    'message' => "{$user->name} registered a resident account and is awaiting Admin approval.",
                    'is_read' => false,
                ])->save();
            }
        }

        event(new Registered($user));

        /*
        |--------------------------------------------------------------------------
        | Count the successful registration
        |--------------------------------------------------------------------------
        */

        RateLimiter::hit($this->throttleKey(), 600);

        /*
        |--------------------------------------------------------------------------
        | Remove passwords from Livewire component state
        |--------------------------------------------------------------------------
        */

        $this->password = '';
        $this->password_confirmation = '';

        /*
        |--------------------------------------------------------------------------
        | Do not automatically authenticate pending accounts
        |--------------------------------------------------------------------------
        */

        session()->flash(
            'status',
            'Your resident account was created successfully and is awaiting Admin approval.'
        );

        $this->redirectRoute('login', navigate: true);
    }

    /**
     * Prevent excessive account creation.
     */
    /**
     * Validate the resident-declared legal age independently from the
     * established registration validation array.
     */
    protected function validateResidentAge(): void
    {
        validator(
            [
                'date_of_birth' =>
                    $this->date_of_birth,

            ],
            [
                'date_of_birth' => [
                    'required',
                    'date_format:Y-m-d',
                    'before_or_equal:'
                        . now()
                            ->subYears(18)
                            ->toDateString(),
                    'after_or_equal:'
                        . now()
                            ->subYears(120)
                            ->toDateString(),
                ],

            ],
            [
                'date_of_birth.required' =>
                    'Date of birth is required.',

                'date_of_birth.date_format' =>
                    'Enter a valid date of birth.',

                'date_of_birth.before_or_equal' =>
                    'Resident registration is limited to persons 18 years old or older.',

                'date_of_birth.after_or_equal' =>
                    'Enter a plausible date of birth.',

            ]
        )->validate();
    }
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 3)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Too many registration attempts. Try again in {$seconds} seconds.",
        ]);
    }

    /**
     * Generate a registration throttle key.
     */
    protected function throttleKey(): string
    {
        return 'registration|' . request()->ip();
    }
}; ?>

<div class="tn21-form flex flex-col gap-6">
    <div class="tn21-card-branding">
        <h1 class="tn21-login-title" style="font-size: clamp(24px, 3vw, 32px); line-height: 1.18;">
            Create a resident account
        </h1>
    </div>

    <x-auth-session-status
        class="text-center"
        :status="session('status')"
    />

    <form
    wire:submit="register"
    class="flex flex-col gap-6"
    x-data="{
        passwordValue: '',
        confirmationValue: '',

        strengthScore(value) {
            value = value || '';

            let score = 0;

            if (value.length >= 12) {
                score++;
            }

            if (/[a-z]/.test(value)) {
                score++;
            }

            if (/[A-Z]/.test(value)) {
                score++;
            }

            if (/[0-9]/.test(value)) {
                score++;
            }

            if (/[^A-Za-z0-9]/.test(value)) {
                score++;
            }

            return value.length < 12 ? Math.min(score, 2) : score;
        },

        strengthLabel(value) {
            const labels = [
                'Start typing',
                'Very weak',
                'Weak',
                'Fair',
                'Strong',
                'Very strong',
            ];

            return labels[this.strengthScore(value)];
        },

        strengthClass(value) {
            const classes = [
                'is-empty',
                'is-very-weak',
                'is-weak',
                'is-fair',
                'is-strong',
                'is-very-strong',
            ];

            return classes[this.strengthScore(value)];
        },

        passwordsMatch() {
            return this.confirmationValue.length > 0
                && this.passwordValue === this.confirmationValue;
        }
    }"
>
    {{-- Full Name --}}
    <div class="grid gap-2">
        <flux:input
            wire:model="name"
            id="name"
            :label="__('Full name')"
            type="text"
            name="name"
            required
            autofocus
            autocomplete="name"

        />
    </div>

    {{-- Email Address --}}
    <div class="grid gap-2">
        <flux:input
            wire:model="email"
            id="email"
            :label="__('Email address')"
            type="email"
            name="email"
            required
            autocomplete="email"

        />
    </div>

{{-- Contact Number and Address --}}
<div class="grid gap-6 sm:grid-cols-2">
    <div class="grid gap-2">
        <flux:input
            wire:model="contact_number"
            id="contact_number"
            :label="__('Contact number')"
            type="tel"
            name="contact_number"
            required
            autocomplete="tel"
            inputmode="tel"
            maxlength="13"

        />
    </div>

    <div class="grid gap-2">
        <flux:input
            wire:model="address"
            id="address"
            :label="__('Address')"
            type="text"
            name="address"
            required
            autocomplete="street-address"
            maxlength="500"

        />
    </div>
</div>

    {{-- One searchable field; only an approved barangay ID is submitted. --}}
    <div class="grid gap-2"
        x-data="{
            items: @js($barangays->map(fn ($barangay) => ['id' => (string) $barangay->id, 'name' => $barangay->barangay_name])->values()->all()),
            selected: $wire.entangle('barangay_id'),
            query: '', open: false, active: -1, above: false, menuHeight: 176,
            init() {
                this.query = this.items.find(item => item.id === String(this.selected))?.name || '';
            },
            normalize(value) {
                return String(value || '').toLocaleLowerCase().trim().replace(/\s+/g, ' ');
            },
            get filtered() {
                const current = this.items.find(item => item.id === String(this.selected));
                if (current && this.query === current.name) return this.items;
                const needle = this.normalize(this.query);
                return this.items.filter(item => this.normalize(item.name).includes(needle));
            },
            showOptions() {
                const bounds = this.$refs.searchField.getBoundingClientRect();
                const viewportHeight = window.visualViewport?.height || window.innerHeight;
                const below = viewportHeight - bounds.bottom - 12;
                const above = bounds.top - 12;
                this.above = below < 176 && above > below;
                this.menuHeight = Math.max(48, Math.min(176, this.above ? above : below));
                this.open = true;
            },
            search(value) {
                this.query = value;
                this.selected = '';
                this.showOptions();
                this.active = -1;
            },
            choose(item) {
                if (!item) return;
                this.selected = item.id;
                this.query = item.name;
                this.open = false;
                this.active = -1;
            },
            finish() {
                if (!this.open) return;
                const exact = this.items.filter(item => this.normalize(item.name) === this.normalize(this.query));
                if (!this.selected && exact.length === 1) this.choose(exact[0]);
                this.open = false;
                this.active = -1;
            },
            move(step) {
                this.showOptions();
                const length = this.filtered.length;
                if (!length) { this.active = -1; return; }
                this.active = this.active < 0 ? (step > 0 ? 0 : length - 1) : (this.active + step + length) % length;
                this.$nextTick(() => {
                    const option = document.getElementById('signup-barangay-option-' + this.filtered[this.active]?.id);
                    const menu = this.$refs.optionsMenu;
                    if (!option || !menu) return;
                    const bounds = option.getBoundingClientRect();
                    const viewport = menu.getBoundingClientRect();
                    if (bounds.top < viewport.top) menu.scrollTop += bounds.top - viewport.top;
                    else if (bounds.bottom > viewport.bottom) menu.scrollTop += bounds.bottom - viewport.bottom;
                });
            },
            enter(event) {
                if (!this.open) return;
                event.preventDefault();
                if (this.active >= 0) this.choose(this.filtered[this.active]);
                else this.finish();
            }
        }"
        @resize.window="if (open) showOptions()"
        @click.outside="finish()"
        @focusout="if (!$el.contains($event.relatedTarget)) finish()">
        <label for="barangay_id" class="text-sm font-semibold text-slate-800">Barangay of Residence</label>
        <div class="relative">
            <input id="barangay_id" x-ref="searchField" type="text" role="combobox" aria-autocomplete="list"
                aria-controls="signup-barangay-options" :aria-expanded="open ? 'true' : 'false'"
                :aria-activedescendant="open && active >= 0 ? 'signup-barangay-option-' + filtered[active]?.id : null"
                @error('barangay_id') aria-invalid="true" aria-describedby="signup-barangay-error" @enderror
                autocomplete="off" required x-model="query"
                @input="search($event.target.value)" @focus="showOptions(); active = -1"
                @click="showOptions()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)"
                @keydown.enter="enter($event)" @keydown.escape.stop.prevent="open = false; active = -1"
                class="h-11 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                style="padding-right: 2.5rem;">
            <button type="button" aria-label="Show barangays" tabindex="-1"
                @mousedown.prevent @click="if (open) { finish(); } else { $refs.searchField?.focus({preventScroll: true}); showOptions(); active = -1; }"
                class="absolute right-0 top-0 flex h-11 w-10 items-center justify-center text-slate-600"
                style="position: absolute; right: 0; top: 0; height: 100%; width: 2.5rem; background: transparent; border: 0;">
                <svg width="16" height="16" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 8 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        <div x-cloak x-show="open" x-ref="optionsMenu" class="rounded-xl border border-slate-300 bg-white text-slate-800 shadow-lg dark:bg-slate-800 dark:text-slate-100"
            :style="{maxHeight: menuHeight + 'px', top: above ? 'auto' : 'calc(100% + 4px)', bottom: above ? 'calc(100% + 4px)' : 'auto'}"
            style="position: absolute; left: 0; right: 0; z-index: 50; overflow-y: auto; overscroll-behavior: contain; padding: 0.25rem; border-block: 8px solid transparent; border-inline-end: 6px solid transparent; clip-path: inset(0 round .75rem); scrollbar-width: thin; scrollbar-color: #94a3b8 transparent;">
            <div id="signup-barangay-options" role="listbox" aria-label="Barangays of Dao">
                <template x-for="(item, index) in filtered" :key="item.id">
                    <button type="button" role="option" tabindex="-1" :id="'signup-barangay-option-' + item.id"
                        :aria-selected="String(selected) === item.id ? 'true' : 'false'"
                        :class="active === index || String(selected) === item.id ? 'bg-blue-100 text-blue-900 dark:bg-blue-900 dark:text-white' : ''"
                        @mousedown.prevent @click="choose(item)" @mouseenter="active = index"
                        class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-blue-100 dark:hover:bg-blue-900"
                        style="display: block; width: 100%; text-align: left; padding: 0.55rem 0.75rem;"
                        x-text="item.name"></button>
                </template>
            </div>
            <p x-show="filtered.length === 0" role="status" class="px-3 py-2 text-sm">No matching barangays.</p>
        </div>
        </div>
        @error('barangay_id')
            <p id="signup-barangay-error" class="text-sm font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-2">
        <flux:input
            wire:model="date_of_birth"
            id="date_of_birth"
            :label="__('Date of birth (18+)')"
            type="date"
            name="date_of_birth"
            required
            autocomplete="bday"
            min="{{ now()->subYears(120)->toDateString() }}"
            max="{{ now()->subYears(18)->toDateString() }}"
        />
    </div>
    {{-- Password --}}
    <div class="grid gap-2">
        <flux:input
            wire:model="password"
            x-model="passwordValue"
            id="password"
            :label="__('Password')"
            type="password"
            name="password"
            required
            autocomplete="new-password"

            viewable
        />

        <div data-tn-password-feedback-slot="strength" style="height: 1.5rem; min-height: 1.5rem; display: flex; align-items: center; min-width: 0;">
            <div class="tn-password-strength-heading" x-show="passwordValue.length > 0" x-cloak
                style="width: 100%; line-height: 1.25rem; white-space: nowrap;">
                <span>Password strength</span>
                <strong :class="strengthClass(passwordValue)" x-text="strengthLabel(passwordValue)" aria-live="polite"></strong>
            </div>
        </div>
    </div>

    {{-- Confirm Password --}}
    <div class="grid gap-2">
        <flux:input
            wire:model="password_confirmation"
            x-model="confirmationValue"
            id="password_confirmation"
            :label="__('Confirm password')"
            type="password"
            name="password_confirmation"
            required
            autocomplete="new-password"

            viewable
        />

        <div data-tn-password-feedback-slot="match" style="height: 1.5rem; min-height: 1.5rem; display: flex; align-items: center; min-width: 0;">
            <div class="tn-password-match" x-show="confirmationValue.length > 0" x-cloak
                :class="passwordsMatch() ? 'is-match' : 'is-mismatch'" aria-live="polite"
                style="width: 100%; line-height: 1.25rem; white-space: nowrap;">
                <span x-text="passwordsMatch() ? 'Passwords match' : 'Passwords do not match'"></span>
            </div>
        </div>
    </div>

    {{-- Account Approval Notice --}}
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-center text-sm text-amber-800">
        Admin approval is required before login.
    </div>

    {{-- Submit --}}
    <div class="flex items-center justify-end">
        <flux:button
            type="submit"
            variant="primary"
            class="w-full"
        >
            {{ __('Create resident account') }}
        </flux:button>
    </div>
</form>

    <div class="space-x-1 text-center text-sm text-zinc-600 dark:text-zinc-400">
        <span>Already have an approved account?</span>

        <x-text-link href="{{ route('login') }}">
            {{ __('Log in') }}
        </x-text-link>
    </div>
</div>
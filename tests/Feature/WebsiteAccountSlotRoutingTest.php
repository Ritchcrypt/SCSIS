<?php

namespace Tests\Feature;

use Illuminate\Auth\Events\Authenticated;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Mockery;
use Tests\TestCase;

final class WebsiteAccountSlotRoutingTest extends TestCase
{
    private const A = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private const B = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';
    private string $directory;
    private array $baseSession;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tn-slot-proof-'.bin2hex(random_bytes(8));
        File::makeDirectory($this->directory, 0700, true);
        // Isolated file sessions and fake identities; no real users or production database.
        config([
            'account_tabs.path_slots' => true,
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'file',
            'session.files' => $this->directory,
            'session.cookie' => 'tn_slot_proof',
            'session.path' => '/',
            'session.domain' => null,
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.encrypt' => true,
            'session.lottery' => [0, 100],
            'session.expire_on_close' => true,
            'auth.providers.users.driver' => 'tn-proof-provider',
            'auth.guards.web.provider' => 'users',
        ]);
        $this->baseSession = config('session');
        Event::fake([Login::class, Logout::class, Authenticated::class]);
        $provider = Mockery::mock(UserProvider::class);
        $provider->shouldReceive('retrieveById')->andReturnUsing(fn ($id) => new GenericUser(['id' => (int) $id, 'remember_token' => null, 'password' => '$2y$04$6l/bpSzdQVL.BszINHVeJO/dzOVNh9RLEbYahko8/6mllwKi9z/3i']));
        $provider->shouldReceive('retrieveByToken')->never();
        $provider->shouldReceive('updateRememberToken')->never();
        Auth::provider('tn-proof-provider', fn () => $provider);
        // Laravel normally skips CSRF checks in the testing environment. Exercise the real middleware here.
        $this->app->instance('env', 'local');
        Route::match(['GET', 'POST', 'DELETE'], '/__proof', function (Request $request) {
            if ($request->isMethod('POST')) {
                $id = $request->input('user');
                abort_unless(in_array($id, [101, 202], true), 422);
                Auth::guard('web')->login(new GenericUser(['id' => $id, 'remember_token' => null, 'password' => '$2y$04$6l/bpSzdQVL.BszINHVeJO/dzOVNh9RLEbYahko8/6mllwKi9z/3i']), false);
                $request->session()->regenerate();
            } elseif ($request->isMethod('DELETE')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            return response()->json([
                'user' => Auth::guard('web')->id(), 'csrf' => $request->session()->token(),
                'request_url' => $request->url(), 'path' => $request->path(),
                'login' => route('login'), 'relative_login' => route('login', [], false),
                'roundtrip' => url(route('login', [], false)),
                'pulse' => route('notifications.pulse', [], false),
                'livewire_update' => app('livewire')->getUpdateUri(),
                'asset' => asset('notification-audio/tabangnow_low_v1.mp3'),
                'new_account' => \App\Support\LocalAccountTabs::loginUrl($request),
            ]);
        })->middleware([
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ValidateCsrfToken::class,
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->directory)) {
            File::deleteDirectory($this->directory);
        }
        parent::tearDown();
    }

    private function hit(string $method, string $slot, array $cookies = [], array $data = []): TestResponse
    {
        // Each HTTP request has a fresh session manager driver and authentication guard in PHP-FPM.
        // Explicitly reset those cached instances because PHPUnit reuses this application.
        config(['session' => $this->baseSession]);
        Auth::forgetGuards();
        app('session')->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app->forgetInstance('cookie');
        Cookie::clearResolvedInstance('cookie');
        return $this->call($method, 'https://account-proof.test/__tn_account/'.$slot.'/__proof', $data, $cookies, [], ['HTTP_ACCEPT' => 'application/json']);
    }

    private function cookieName(string $slot): string
    {
        return 'tn_slot_proof_slot_'.$slot;
    }

    private function sessionCookie(TestResponse $response, string $slot): string
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === $this->cookieName($slot)) {
                $this->assertSame('/__tn_account/'.$slot, $cookie->getPath());
                $this->assertTrue($cookie->isSecure());
                $this->assertTrue($cookie->isHttpOnly());
                $this->assertEmpty($cookie->getDomain());
                return (string) $cookie->getValue();
            }
        }
        $this->fail('Expected scoped session cookie was not issued.');
    }

    public function test_separate_accounts_csrf_and_logout_do_not_share_sessions(): void
    {
        $a0 = $this->hit('GET', self::A)->assertOk()->assertJsonPath('user', null);
        $b0 = $this->hit('GET', self::B)->assertOk()->assertJsonPath('user', null);
        $a = [$this->cookieName(self::A) => $this->sessionCookie($a0, self::A)];
        $b = [$this->cookieName(self::B) => $this->sessionCookie($b0, self::B)];
        $this->assertNotSame($a0->json('csrf'), $b0->json('csrf'));
        foreach ([self::A => $a0, self::B => $b0] as $slot => $response) {
            $prefix = '/__tn_account/'.$slot;
            $origin = 'https://account-proof.test';
            $response->assertJsonPath('request_url', $origin.$prefix.'/__proof')
                ->assertJsonPath('path', '__proof')
                ->assertJsonPath('login', $origin.$prefix.'/login')
                ->assertJsonPath('relative_login', $prefix.'/login')
                ->assertJsonPath('roundtrip', $origin.$prefix.'/login')
                ->assertJsonPath('pulse', $prefix.'/notifications/pulse')
                ->assertJsonPath('asset', $origin.'/notification-audio/tabangnow_low_v1.mp3');
            $this->assertStringStartsWith($prefix.'/', $response->json('livewire_update'));
            $this->assertMatchesRegularExpression('~\Ahttps://account-proof\.test/__tn_account/[0-9a-f]{32}/login\z~', $response->json('new_account'));
            $this->assertNotSame($origin.$prefix.'/login', $response->json('new_account'));
        }
        $aLogin = $this->hit('POST', self::A, $a + $b, ['user' => 101, '_token' => $a0->json('csrf')])->assertOk()->assertJsonPath('user', 101);
        $a = [$this->cookieName(self::A) => $this->sessionCookie($aLogin, self::A)];
        $bLogin = $this->hit('POST', self::B, $a + $b, ['user' => 202, '_token' => $b0->json('csrf')])->assertOk()->assertJsonPath('user', 202);
        $b = [$this->cookieName(self::B) => $this->sessionCookie($bLogin, self::B)];
        $both = $a + $b;
        $this->hit('GET', self::A, $both)->assertOk()->assertJsonPath('user', 101);
        $this->hit('GET', self::B, $both)->assertOk()->assertJsonPath('user', 202);
        $this->hit('DELETE', self::B, $both, ['_token' => $aLogin->json('csrf')])->assertStatus(419);
        $this->hit('GET', self::B, $both)->assertOk()->assertJsonPath('user', 202);
        // Other slot's cookie alone or relabeled ciphertext must never authenticate this slot.
        $this->hit('GET', self::B, $a)->assertOk()->assertJsonPath('user', null);
        $this->hit('GET', self::B, [$this->cookieName(self::B) => reset($a)])->assertOk()->assertJsonPath('user', null);
        $this->hit('DELETE', self::A, $both, ['_token' => $aLogin->json('csrf')])->assertOk()->assertJsonPath('user', null);
        $this->hit('GET', self::A, $both)->assertOk()->assertJsonPath('user', null);
        $this->hit('GET', self::B, $both)->assertOk()->assertJsonPath('user', 202);
    }

    public function test_automatic_livewire_assets_are_injected_before_scope_is_restored(): void
    {
        Route::get('/__slot_asset_proof', function () {
            \Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets::$forceAssetInjection = true;
            return response('<html><head></head><body>Scoped Livewire asset proof</body></html>');
        })->middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class]);

        $prefix = '/__tn_account/'.self::A;
        try {
            $response = $this->call('GET', 'https://account-proof.test'.$prefix.'/__slot_asset_proof')->assertOk();
            $html = $response->getContent();
            $this->assertSame(1, substr_count($html, 'data-update-uri='));
            $this->assertMatchesRegularExpression('~data-update-uri="https://account-proof\.test'.$prefix.'/livewire-[0-9a-f]{8}/update"~', $html);
            $this->assertMatchesRegularExpression('~data-module-url="https://account-proof\.test'.$prefix.'/livewire-[0-9a-f]{8}"~', $html);
        } finally {
            \Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets::$forceAssetInjection = false;
            \Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = false;
        }
    }

    public function test_unscoped_route_remains_unscoped(): void
    {
        $this->call('GET', 'https://account-proof.test/__proof')->assertOk()
            ->assertJsonPath('relative_login', '/login')
            ->assertJsonPath('pulse', '/notifications/pulse');
    }

    public function test_scoped_mobile_api_is_rejected(): void
    {
        $this->call('GET', 'https://account-proof.test/__tn_account/'.self::A.'/api/v1/dashboard')->assertNotFound();
    }

    public function test_production_slots_are_disabled_without_explicit_opt_in(): void
    {
        $this->app->instance('env', 'production');
        config(['app.url' => 'https://account-proof.test', 'account_tabs.production_path_slots' => false]);
        $this->hit('GET', self::A)->assertNotFound();
    }

    public function test_production_slots_use_only_the_canonical_https_origin(): void
    {
        $this->app->instance('env', 'production');
        config(['app.url' => 'https://account-proof.test', 'account_tabs.production_path_slots' => true]);
        $a0 = $this->hit('GET', self::A)->assertOk()->assertJsonPath('user', null);
        $b0 = $this->hit('GET', self::B)->assertOk()->assertJsonPath('user', null);
        $a = [$this->cookieName(self::A) => $this->sessionCookie($a0, self::A)];
        $b = [$this->cookieName(self::B) => $this->sessionCookie($b0, self::B)];
        $aLogin = $this->hit('POST', self::A, $a + $b, ['user' => 101, '_token' => $a0->json('csrf')])->assertOk()->assertJsonPath('user', 101);
        $a = [$this->cookieName(self::A) => $this->sessionCookie($aLogin, self::A)];
        $bLogin = $this->hit('POST', self::B, $a + $b, ['user' => 202, '_token' => $b0->json('csrf')])->assertOk()->assertJsonPath('user', 202);
        $b = [$this->cookieName(self::B) => $this->sessionCookie($bLogin, self::B)];
        $this->hit('GET', self::A, $a + $b)->assertOk()->assertJsonPath('user', 101);
        $this->hit('GET', self::B, $a + $b)->assertOk()->assertJsonPath('user', 202);
        $this->hit('DELETE', self::B, $a + $b, ['_token' => $aLogin->json('csrf')])->assertStatus(419);
        $this->hit('DELETE', self::A, $a + $b, ['_token' => $aLogin->json('csrf')])->assertOk()->assertJsonPath('user', null);
        $this->hit('GET', self::B, $a + $b)->assertOk()->assertJsonPath('user', 202);
        $prefix = '/__tn_account/'.self::B.'/__proof';
        foreach (['http://account-proof.test', 'https://other.test', 'https://account-proof.test:8443'] as $origin) {
            $this->call('GET', $origin.$prefix)->assertNotFound();
        }
        config(['session.domain' => '.account-proof.test']);
        $this->call('GET', 'https://account-proof.test'.$prefix)->assertNotFound();
    }

}
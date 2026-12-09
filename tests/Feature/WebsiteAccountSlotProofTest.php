<?php

namespace Tests\Feature;

use App\Http\Middleware\SelectWebsiteAccountSlot;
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

final class WebsiteAccountSlotProofTest extends TestCase
{
    private const A = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private const B = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';
    private string $directory;
    private array $baseSession;

    protected function setUp(): void
    {
        parent::setUp();
        // This fixture exercises the selector directly; routing tests exercise the global mount.
        $this->withoutMiddleware(\App\Http\Middleware\MountWebsiteAccountSlot::class);
        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tn-slot-proof-'.bin2hex(random_bytes(8));
        File::makeDirectory($this->directory, 0700, true);
        // Isolated file sessions and fake identities; no real users or production database.
        config([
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
        Route::match(['GET', 'POST', 'DELETE'], '/__tn_account/{slot}/__proof', function (Request $request) {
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
            return response()->json(['user' => Auth::guard('web')->id(), 'csrf' => $request->session()->token()]);
        })->where('slot', '[0-9a-f]{32}')->middleware([
            SelectWebsiteAccountSlot::class,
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
}

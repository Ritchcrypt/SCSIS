<?php

namespace Tests\Feature;

use App\Support\LocalAccountTabs;
use Illuminate\Http\Request;
use Tests\TestCase;

final class WebsiteLocalAccountTabsTest extends TestCase
{
    public function test_local_account_links_use_new_host_at_current_port(): void
    {
        $this->app->instance('env', 'local');
        config(['session.domain' => null, 'session.path' => '/', 'session.http_only' => true]);
        $request = Request::create('http://127.0.0.1:8123/official/dashboard');
        $first = LocalAccountTabs::loginUrl($request);
        $second = LocalAccountTabs::loginUrl($request);
        $this->assertMatchesRegularExpression('/\Ahttp:\/\/tn-account-[0-9a-f]{16}\.localhost:8123\/login\z/', $first);
        $this->assertNotSame($first, $second);
        $this->assertNotNull(LocalAccountTabs::loginUrl(Request::create($first)));
    }

    public function test_account_links_are_disabled_for_unsafe_or_nonlocal_configuration(): void
    {
        $request = Request::create('http://localhost:8000/dashboard');
        config(['session.domain' => null, 'session.path' => '/', 'session.http_only' => true]);
        $this->app->instance('env', 'production');
        $this->assertNull(LocalAccountTabs::loginUrl($request));
        $this->app->instance('env', 'local');
        $this->assertNull(LocalAccountTabs::loginUrl(Request::create('https://example.org/dashboard')));
        config(['session.domain' => '.localhost']);
        $this->assertNull(LocalAccountTabs::loginUrl($request));
        config(['session.domain' => null, 'session.http_only' => false]);
        $this->assertNull(LocalAccountTabs::loginUrl($request));
    }

    public function test_deployed_account_tabs_use_configured_https_wildcard_and_new_slots(): void
    {
        $this->configureProductionTabs();
        $request = Request::create('https://example.com/official/dashboard');
        $first = LocalAccountTabs::loginUrl($request);
        $second = LocalAccountTabs::loginUrl($request);
        $this->assertMatchesRegularExpression('/\Ahttps:\/\/tn-account-[0-9a-f]{32}\.example\.com\/login\z/', $first);
        $this->assertNotSame($first, $second);
        $this->assertNotNull(LocalAccountTabs::loginUrl(Request::create($first)));
        $this->assertNotNull(LocalAccountTabs::loginUrl(Request::create('https://resident.example.com/login')));
        $this->assertNotNull(LocalAccountTabs::loginUrl(Request::create('https://service.up.railway.app/login')));
    }

    public function test_production_tabs_fail_closed_for_unsafe_configuration_or_host(): void
    {
        $this->configureProductionTabs();
        $request = Request::create('https://example.com/dashboard');
        $this->assertNull(LocalAccountTabs::loginUrl(Request::create('http://example.com/dashboard')));
        $this->assertNull(LocalAccountTabs::loginUrl(Request::create('https://example.com:8443/dashboard')));
        $this->assertNull(LocalAccountTabs::loginUrl(Request::create('https://example.com.evil.test/dashboard')));
        $this->assertNull(LocalAccountTabs::loginUrl(Request::create('https://random.example.com/dashboard')));
        config(['session.domain' => '.example.com']);
        $this->assertNull(LocalAccountTabs::loginUrl($request));
        config(['session.domain' => null, 'session.secure' => false]);
        $this->assertNull(LocalAccountTabs::loginUrl($request));
        config(['session.secure' => true, 'session.same_site' => 'none']);
        $this->assertNull(LocalAccountTabs::loginUrl($request));
        config(['session.same_site' => 'lax', 'account_tabs.domain' => '*.example.com']);
        $this->assertNull(LocalAccountTabs::loginUrl($request));
        config(['account_tabs.domain' => 'example.com', 'account_tabs.enabled' => false]);
        $this->assertNull(LocalAccountTabs::loginUrl($request));
    }

    public function test_enabled_production_host_guard_preserves_health_and_rejects_unlisted_hosts(): void
    {
        $this->configureProductionTabs();
        $middleware = new \App\Http\Middleware\RestrictAccountTabHosts();
        $next = fn ($request) => new \Symfony\Component\HttpFoundation\Response('OK');
        foreach (['https://example.com/login', 'https://official.example.com/login',
            'https://service.up.railway.app/api/v1/mobile/version', 'http://healthcheck.railway.app/up'] as $url) {
            $this->assertSame(200, $middleware->handle(Request::create($url), $next)->getStatusCode());
        }
        foreach (['https://example.com.evil.test/login', 'https://random.example.com/login',
            'https://healthcheck.railway.app/login'] as $url) {
            $this->assertSame(400, $middleware->handle(Request::create($url), $next)->getStatusCode());
        }
        config(['account_tabs.enabled' => false]);
        $this->assertSame(200, $middleware->handle(Request::create('https://other.test/login'), $next)->getStatusCode());
    }

    private function configureProductionTabs(): void
    {
        $this->app->instance('env', 'production');
        config([
            'app.url' => 'https://example.com',
            'account_tabs.enabled' => true,
            'account_tabs.domain' => 'example.com',
            'account_tabs.additional_hosts' => 'service.up.railway.app',
            'session.domain' => null,
            'session.path' => '/',
            'session.http_only' => true,
            'session.secure' => true,
            'session.same_site' => 'lax',
        ]);
    }
}

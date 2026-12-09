<?php

namespace App\Http\Middleware;

use App\Http\WebsiteAccountScopeRequest;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Symfony\Component\HttpFoundation\Response;

final class MountWebsiteAccountSlot
{
    public static function enabled(Request $request): bool
    {
        $allowed = app()->environment(['local', 'testing'])
            && (bool) config('account_tabs.path_slots', false);
        if (app()->environment('production')) {
            $canonical = parse_url((string) config('app.url'));
            $allowed = (bool) config('account_tabs.production_path_slots', false)
                && is_array($canonical)
                && ($canonical['scheme'] ?? '') === 'https'
                && ! isset($canonical['user']) && ! isset($canonical['pass'])
                && ($canonical['port'] ?? 443) === 443
                && strtolower((string) ($canonical['host'] ?? '')) === strtolower($request->getHost())
                && $request->getPort() === 443;
        }
        return $allowed
            && $request->isSecure()
            && $request->getBaseUrl() === ''
            && ! filled(config('session.domain'))
            && config('session.http_only')
            && config('session.secure')
            && in_array(config('session.same_site'), ['lax', 'strict'], true);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();
        if ($path !== '/__tn_account' && ! str_starts_with($path, '/__tn_account/')) {
            return $next($request);
        }
        // An explicit opt-in is required in production; reject an unsafe cookie path.
        abort_unless(self::enabled($request) && config('session.path') === '/', 404);
        abort_unless(preg_match('~\A(/__tn_account/[0-9a-f]{32})(/.*)?\z~D', $path, $match), 404);
        $inner = $match[2] ?? '/';
        $decoded = rawurldecode($inner);
        // No alternate encodings, traversal, nested slots, health checks or mobile API.
        abort_if(preg_match('~%(?:2f|5c|25|00)~i', $inner)
            || preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\x00-\x1f\x7f\\\\]~', $decoded)
            || preg_match('~\A/(?:api|up|__tn_account)(?:/|\z)~iD', $decoded)
            || str_starts_with($decoded, '//'), 404);
        $scope = $match[1];
        $url = app('url');
        $formatter = $url->pathFormatter();
        $session = config('session');
        $assetRoot = config('app.asset_url');
        $mounted = WebsiteAccountScopeRequest::mount($request, $scope);
        try {
            return app(SelectWebsiteAccountSlot::class)->handle($request, function () use ($next, $request, $mounted, $scope, $url, $formatter, $assetRoot): Response {
                // SelectWebsiteAccountSlot filtered the original cookie bag; reproduce that
                // filtered bag on the mounted request before Laravel's normal web middleware.
                $mounted->cookies->replace($request->cookies->all());
                app()->instance('request', $mounted);
                Facade::clearResolvedInstance('request');
                $url->setRequest($mounted);
                $url->forceRootUrl($mounted->root());
                $url->useAssetOrigin($assetRoot ?: $mounted->getSchemeAndHttpHost());
                $url->formatPathUsing(function ($path, $route = null) use ($scope, $formatter) {
                    // route(..., false) already contains the mount. Avoid doubling it in url()/redirect().
                    if ($path === $scope || str_starts_with($path, $scope.'/')) {
                        $path = substr($path, strlen($scope)) ?: '/';
                    }
                    return $formatter($path, $route);
                });
                $response = $next($mounted);
                // Livewire 4 normally injects its frontend assets in RequestHandled,
                // after this middleware has restored the unscoped URL generator.
                // Render its own assets now, using its existing deduplication flags.
                $this->injectScopedLivewireAssets($response);
                return $response;
            });
        } finally {
            config(['session' => $session]);
            app('cookie')->setDefaultPathAndDomain($session['path'], $session['domain'], $session['secure'], $session['same_site']);
            $url->forceRootUrl(null);
            $url->useAssetOrigin($assetRoot);
            $url->formatPathUsing($formatter);
            app()->instance('request', $request);
            Facade::clearResolvedInstance('request');
            $url->setRequest($request);
        }
    }
    private function injectScopedLivewireAssets(Response $response): void
    {
        if ($response->getStatusCode() !== 200
            || ! str_contains(strtolower((string) $response->headers->get('Content-Type')), 'text/html')
            || ! $response instanceof \Illuminate\Http\Response) {
            return;
        }
        $html = $response->getContent();
        if (! is_string($html) || ! str_contains($html, '</html>')) return;

        $force = \Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets::$forceAssetInjection;
        $rendered = \Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest;
        if (! $force && (! $rendered || config('livewire.inject_assets', true) === false)) return;

        $head = \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles();
        $body = \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scripts();
        if (trim($head) === '' && trim($body) === '') return;
        $original = $response->original;
        $response->setContent(\Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets::injectAssets($html, $head."\n", $body."\n"));
        $response->original = $original;
        $response->headers->remove('Content-Length');
    }
}
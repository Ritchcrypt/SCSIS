<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Independent browser origins; never put session IDs or credentials in URLs. */
final class LocalAccountTabs
{
    public static function loginUrl(Request $request): ?string
    {
        if (\App\Http\Middleware\MountWebsiteAccountSlot::enabled($request)) {
            return $request->getSchemeAndHttpHost().'/__tn_account/'.bin2hex(random_bytes(16)).'/login';
        }
        if (filled(config('session.domain'))
            || config('session.path') !== '/'
            || ! config('session.http_only')) {
            return null;
        }

        $host = strtolower($request->getHost());
        if (app()->environment('local')) {
            if (! in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true)
                && ! preg_match('/\A[a-z0-9-]+\.localhost\z/D', $host)) {
                return null;
            }
            $port = $request->getPort();
            if ($port < 1 || $port > 65535) {
                return null;
            }
            $scheme = $request->isSecure() ? 'https' : 'http';
            $slot = 'tn-account-'.bin2hex(random_bytes(8)).'.localhost';
            return $scheme.'://'.$slot.':'.$port.route('login', absolute: false);
        }

        $domain = self::productionDomain();
        if ($domain === null
            || ! $request->isSecure()
            || (int) $request->getPort() !== 443
            || ! config('session.secure')
            || ! in_array(strtolower((string) config('session.same_site')), ['lax', 'strict'], true)
            || ! self::allowsProductionHost($host)) {
            return null;
        }

        $slot = 'tn-account-'.bin2hex(random_bytes(16)).'.'.$domain;
        return 'https://'.$slot.route('login', absolute: false);
    }

    /** A dedicated, operator-controlled wildcard domain is required. */
    public static function productionDomain(): ?string
    {
        if (! app()->environment('production') || ! config('account_tabs.enabled')) {
            return null;
        }
        $domain = strtolower(trim((string) config('account_tabs.domain')));
        $canonical = parse_url((string) config('app.url'));
        if (! self::validDnsName($domain) || strlen($domain) > 209
            || ! is_array($canonical) || ($canonical['scheme'] ?? '') !== 'https'
            || ! self::validDnsName(strtolower((string) ($canonical['host'] ?? '')))
            || (isset($canonical['port']) && $canonical['port'] !== 443)
            || isset($canonical['user']) || isset($canonical['pass'])) {
            return null;
        }
        return $domain;
    }

    public static function allowsProductionHost(string $host): bool
    {
        $domain = self::productionDomain();
        if ($domain === null) {
            return false;
        }
        $host = strtolower($host);
        $canonical = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($host === $canonical) {
            return true;
        }
        foreach (explode(',', (string) config('account_tabs.additional_hosts')) as $alias) {
            $alias = strtolower(trim($alias));
            if (self::validDnsName($alias) && $host === $alias) {
                return true;
            }
        }
        // Fixed convenience slots plus a fresh opaque host per new account tab.
        return preg_match('/\A(?:deru|official|resident|tn-account-[0-9a-f]{32})\.'
            .preg_quote($domain, '/').'\z/D', $host) === 1;
    }

    private static function validDnsName(string $name): bool
    {
        return strlen($name) <= 253
            && str_contains($name, '.')
            && ! str_ends_with($name, '.localhost')
            && filter_var($name, FILTER_VALIDATE_IP) === false
            && preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,62}\z/D', $name) === 1;
    }
}

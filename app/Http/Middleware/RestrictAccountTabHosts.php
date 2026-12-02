<?php

namespace App\Http\Middleware;

use App\Support\LocalAccountTabs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictAccountTabHosts
{
    public function handle(Request $request, Closure $next): Response
    {
        // Preserve all existing local and disabled-production behavior.
        if (LocalAccountTabs::productionDomain() === null) {
            return $next($request);
        }
        $host = strtolower($request->getHost());
        // Railway's health probe uses a distinct hostname. Only the health URL
        // is exempt; that hostname must never serve login or API requests.
        if ($host === 'healthcheck.railway.app' && $request->is('up')
            && ($request->isMethod('GET') || $request->isMethod('HEAD'))) {
            return $next($request);
        }
        if (! LocalAccountTabs::allowsProductionHost($host)) {
            return new Response('Unrecognized application host.', 400);
        }
        return $next($request);
    }
}

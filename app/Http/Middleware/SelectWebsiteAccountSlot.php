<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Select an independent web session before Laravel decrypts cookies or starts a session. */
final class SelectWebsiteAccountSlot
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! preg_match('~\A/__tn_account/([0-9a-f]{32})(?:/|\z)~D', $request->getPathInfo(), $match)) {
            abort(404);
        }
        if (! $request->isSecure() || filled(config('session.domain')) || ! config('session.http_only')
            || ! config('session.secure') || ! in_array(config('session.same_site'), ['lax', 'strict'], true)) {
            abort(403);
        }

        $path = '/__tn_account/'.$match[1];
        $name = (string) config('session.cookie').'_slot_'.$match[1];
        // Never let the original session or remember-me cookie authenticate a slot.
        foreach (array_keys($request->cookies->all()) as $cookieName) {
            if ($cookieName !== $name) {
                $request->cookies->remove($cookieName);
            }
        }
        config(['session.cookie' => $name, 'session.path' => $path, 'session.domain' => null]);
        app('cookie')->setDefaultPathAndDomain($path, null, true, config('session.same_site'));

        return $next($request);
    }
}

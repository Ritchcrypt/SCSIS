<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RejectRetiredWebsiteRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user('web')?->isTanod() && ! $request->routeIs('logout')) {
            abort(403, 'This website account role has been retired. Contact Admin for account review.');
        }
        return $next($request);
    }
}

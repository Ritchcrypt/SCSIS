<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only acknowledge successful, conventional website upload form submissions. */
final class ConfirmWebsiteDraftSaved
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $request->hasSession() || ! $request->user('web') || ! in_array($request->method(), ['POST', 'PATCH', 'PUT'], true)) {
            return $response;
        }

        $id = $request->input('_tn_draft_id');
        if (! is_string($id) || ! preg_match('/\A[a-f0-9]{32}\z/', $id)) {
            return $response;
        }

        // Laravel marks newly flashed values separately from messages left by a previous request.
        $new = (array) $request->session()->get('_flash.new', []);
        if ($response->isRedirection()
            && array_intersect(['success', 'welcome_image_success'], $new)
            && ! array_intersect(['errors', 'error', '_old_input'], $new)) {
            $request->session()->flash('tn_saved_draft', $id);
        }
        return $response;
    }
}

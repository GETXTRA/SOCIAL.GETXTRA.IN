<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin-controlled maintenance mode. Unlike `artisan down`, super admins keep
 * full access and can still sign in, which works on hosts without SSH.
 */
class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Installer::isInstalled() || ! settings()->bool('maintenance.enabled')) {
            return $next($request);
        }

        if ($request->user()?->is_super_admin || $request->is('login', 'logout', 'two-factor-challenge', 'install/*', 'webhooks/*', 'meta/*', 'm/*')) {
            return $next($request);
        }

        return response()->view('errors.maintenance', [
            'message' => settings('maintenance.message'),
        ], 503)->header('Retry-After', '3600');
    }
}

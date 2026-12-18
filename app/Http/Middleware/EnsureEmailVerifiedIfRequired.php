<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Email verification is enforced only when enabled in Admin → Settings,
 * because many fresh shared-hosting installs have no working mail yet.
 */
class EnsureEmailVerifiedIfRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_super_admin && $user->email_verified_at === null && settings()->bool('auth.require_email_verification')) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\CurrentWorkspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = app(CurrentWorkspace::class)->get();

        if ($workspace && $workspace->onboarded_at === null && $request->user()->id === $workspace->owner_id) {
            return redirect()->route('onboarding.show');
        }

        return $next($request);
    }
}

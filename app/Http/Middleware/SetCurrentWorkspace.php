<?php

namespace App\Http\Middleware;

use App\Support\CurrentWorkspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the tenant for the request from the user's current workspace,
 * falling back to the first workspace they belong to.
 */
class SetCurrentWorkspace
{
    public function __construct(private readonly CurrentWorkspace $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        if ($workspace === null || ! $user->belongsToWorkspace($workspace)) {
            $workspace = $user->workspaces()->oldest('workspace_user.created_at')->first();

            if ($workspace === null) {
                return redirect()->route('workspaces.create');
            }

            $user->switchWorkspace($workspace);
        }

        $workspace->loadMissing('plan');
        $this->current->set($workspace);

        return $next($request);
    }
}

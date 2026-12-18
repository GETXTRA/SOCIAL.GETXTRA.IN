<?php

namespace App\Http\Middleware;

use App\Actions\CreateWorkspace;
use App\Support\CurrentWorkspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the workspace for the request. This is a single-owner install, so
 * a user without a workspace gets one created automatically.
 */
class SetCurrentWorkspace
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly CreateWorkspace $createWorkspace,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        if ($workspace === null || ! $user->belongsToWorkspace($workspace)) {
            $workspace = $user->workspaces()->oldest('workspace_user.created_at')->first()
                ?? $this->createWorkspace->handle($user, brand()['name']);

            $user->switchWorkspace($workspace);
        }

        $this->current->set($workspace);

        return $next($request);
    }
}

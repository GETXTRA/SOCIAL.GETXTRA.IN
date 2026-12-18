<?php

namespace App\Http\Controllers;

use App\Models\WorkspaceInvitation;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function show(Request $request, string $token): View|RedirectResponse
    {
        $invitation = $this->find($token);

        if (! $request->user()) {
            $request->session()->put('url.intended', $request->fullUrl());

            return view('invitations.guest', ['invitation' => $invitation, 'token' => $token]);
        }

        return view('invitations.show', ['invitation' => $invitation, 'token' => $token]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->find($token);
        $user = $request->user();

        if (strcasecmp($user->email, $invitation->email) !== 0) {
            return back()->withErrors(['invitation' => __('This invitation was sent to :email. Sign in with that email to accept it.', ['email' => $invitation->email])]);
        }

        $workspace = $invitation->workspace;

        DB::transaction(function () use ($invitation, $workspace, $user) {
            if (! $user->belongsToWorkspace($workspace)) {
                $workspace->members()->attach($user->id, ['role' => $invitation->role]);
            }
            $invitation->delete();
        });

        $user->switchWorkspace($workspace);
        Audit::log('team.invitation_accepted', $workspace, ['role' => $invitation->role], $workspace->id, $user->id);

        return redirect()->route('dashboard')->with('status', __('You joined :workspace.', ['workspace' => $workspace->name]));
    }

    private function find(string $token): WorkspaceInvitation
    {
        $invitation = WorkspaceInvitation::withoutGlobalScopes()
            ->with('workspace')
            ->where('token', hash('sha256', $token))
            ->first();

        abort_if($invitation === null || $invitation->isExpired(), 404);

        return $invitation;
    }
}

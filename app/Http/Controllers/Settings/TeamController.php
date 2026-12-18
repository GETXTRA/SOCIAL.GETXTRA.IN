<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Notifications\WorkspaceInvitationNotification;
use App\Support\Audit;
use App\Support\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class TeamController extends Controller
{
    /** Roles that can be assigned to members (ownership is not transferable here). */
    public const ASSIGNABLE_ROLES = ['admin', 'editor', 'viewer'];

    public function index(CurrentWorkspace $current): View
    {
        $workspace = $current->get();

        return view('settings.team', [
            'workspace' => $workspace,
            'members' => $workspace->members()->orderBy('name')->get(),
            'invitations' => WorkspaceInvitation::latest()->get(),
            'roles' => self::ASSIGNABLE_ROLES,
            'limit' => $workspace->limit('team_members'),
        ]);
    }

    public function invite(Request $request, CurrentWorkspace $current): RedirectResponse
    {
        $workspace = $current->get();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)],
        ]);
        $email = strtolower($data['email']);

        if ($workspace->members()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => __('This person is already a member.')]);
        }

        $seats = $workspace->members()->count() + WorkspaceInvitation::count();
        if (! $workspace->withinLimit('team_members', $seats)) {
            throw ValidationException::withMessages(['email' => __('Your plan’s team member limit has been reached.')]);
        }

        $token = Str::random(48);

        $invitation = WorkspaceInvitation::updateOrCreate(
            ['workspace_id' => $workspace->id, 'email' => $email],
            [
                'role' => $data['role'],
                'token' => hash('sha256', $token),
                'expires_at' => now()->addDays(7),
                'invited_by' => $request->user()->id,
            ]
        );

        Audit::log('team.invited', $invitation, ['email' => $email, 'role' => $data['role']]);

        try {
            Notification::route('mail', $email)->notify(new WorkspaceInvitationNotification($workspace, $request->user(), $token));
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', __('Invitation created, but the email could not be sent. Share this link: :url', [
                'url' => route('invitations.show', $token),
            ]));
        }

        return back()->with('status', __('Invitation sent to :email.', ['email' => $email]));
    }

    public function cancelInvite(CurrentWorkspace $current, WorkspaceInvitation $invitation): RedirectResponse
    {
        // The workspace scope already applies to binding; this is defence in depth.
        abort_unless($invitation->workspace_id === $current->id(), 404);

        $invitation->delete();
        Audit::log('team.invitation_cancelled', null, ['email' => $invitation->email]);

        return back()->with('status', __('Invitation cancelled.'));
    }

    public function updateRole(Request $request, CurrentWorkspace $current, User $user): RedirectResponse
    {
        $workspace = $current->get();
        $data = $request->validate(['role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)]]);

        $this->guardMember($request, $workspace, $user);

        $workspace->members()->updateExistingPivot($user->id, ['role' => $data['role']]);
        Audit::log('team.role_changed', $user, ['role' => $data['role']]);

        return back()->with('status', __('Role updated.'));
    }

    public function remove(Request $request, CurrentWorkspace $current, User $user): RedirectResponse
    {
        $workspace = $current->get();
        $this->guardMember($request, $workspace, $user);

        $workspace->members()->detach($user->id);
        if ($user->current_workspace_id === $workspace->id) {
            $user->forceFill(['current_workspace_id' => null])->save();
        }

        Audit::log('team.member_removed', $user);

        return back()->with('status', __('Member removed.'));
    }

    private function guardMember(Request $request, $workspace, User $user): void
    {
        abort_unless($user->belongsToWorkspace($workspace), 404);
        abort_if($user->id === $workspace->owner_id, 403, __('The workspace owner cannot be changed or removed.'));
        abort_if($user->id === $request->user()->id, 403, __('You cannot change your own role.'));
    }
}

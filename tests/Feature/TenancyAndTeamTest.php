<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Notifications\WorkspaceInvitationNotification;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TenancyAndTeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_scope_isolates_tenant_records(): void
    {
        [, $a] = $this->ownerWithWorkspace();
        [, $b] = $this->ownerWithWorkspace();

        $current = app(CurrentWorkspace::class);
        $current->runAs($a, fn () => WorkspaceInvitation::create(['email' => 'a@x.in', 'role' => 'editor', 'token' => hash('sha256', 'a'), 'expires_at' => now()->addDay()]));
        $current->runAs($b, fn () => WorkspaceInvitation::create(['email' => 'b@x.in', 'role' => 'editor', 'token' => hash('sha256', 'b'), 'expires_at' => now()->addDay()]));

        $this->assertSame(['a@x.in'], $current->runAs($a, fn () => WorkspaceInvitation::pluck('email')->all()));
        $this->assertSame(['b@x.in'], $current->runAs($b, fn () => WorkspaceInvitation::pluck('email')->all()));
        $this->assertSame($a->id, WorkspaceInvitation::withoutGlobalScopes()->where('email', 'a@x.in')->value('workspace_id'));
    }

    public function test_cannot_switch_to_or_touch_another_workspace(): void
    {
        [$alice, $a] = $this->ownerWithWorkspace();
        [, $b] = $this->ownerWithWorkspace();

        $foreign = app(CurrentWorkspace::class)->runAs($b, fn () => WorkspaceInvitation::create([
            'email' => 'x@x.in', 'role' => 'editor', 'token' => hash('sha256', 'x'), 'expires_at' => now()->addDay(),
        ]));

        $this->actingAs($alice)->post(route('workspaces.switch', $b))->assertForbidden();
        $this->actingAs($alice)->delete(route('settings.team.invite.cancel', $foreign))->assertNotFound();
        $this->assertDatabaseHas('workspace_invitations', ['id' => $foreign->id]);
    }

    public function test_owner_invites_and_invitee_accepts(): void
    {
        Notification::fake();
        [$owner, $workspace] = $this->ownerWithWorkspace();

        $this->actingAs($owner)->post(route('settings.team.invite'), ['email' => 'New@Member.in', 'role' => 'editor'])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentOnDemand(WorkspaceInvitationNotification::class, function ($n, $channels, $notifiable) use (&$token) {
            $token = $n->token;

            return $notifiable->routes['mail'] === 'new@member.in';
        });

        // The raw token is never stored.
        $this->assertDatabaseMissing('workspace_invitations', ['token' => $token]);

        $invitee = User::factory()->create(['email' => 'new@member.in']);
        $this->actingAs($invitee)->post(route('invitations.accept', $token))->assertRedirect(route('dashboard'));

        $this->assertSame('editor', $invitee->fresh()->roleIn($workspace));
        $this->assertDatabaseCount('workspace_invitations', 0);
    }

    public function test_invitation_must_match_email_and_not_be_expired(): void
    {
        [$owner, $workspace] = $this->ownerWithWorkspace();
        $inv = app(CurrentWorkspace::class)->runAs($workspace, fn () => WorkspaceInvitation::create([
            'email' => 'right@x.in', 'role' => 'admin', 'token' => hash('sha256', 'tok'), 'expires_at' => now()->addDay(),
        ]));

        $wrong = User::factory()->create(['email' => 'wrong@x.in']);
        $this->actingAs($wrong)->post(route('invitations.accept', 'tok'))->assertSessionHasErrors('invitation');
        $this->assertFalse($wrong->belongsToWorkspace($workspace));

        $inv->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->get(route('invitations.show', 'tok'))->assertNotFound();
    }

    public function test_role_permissions_are_enforced(): void
    {
        [$owner, $workspace] = $this->ownerWithWorkspace();
        $viewer = $this->addMember($workspace, 'viewer');
        $editor = $this->addMember($workspace, 'editor');
        $admin = $this->addMember($workspace, 'admin');

        $this->actingAs($viewer)->get(route('settings.team'))->assertForbidden();
        $this->actingAs($editor)->get(route('settings.team'))->assertForbidden();
        $this->actingAs($editor)->put(route('settings.workspace.update'), ['name' => 'Hack', 'timezone' => 'UTC', 'default_language' => 'en'])->assertForbidden();
        $this->actingAs($admin)->get(route('settings.team'))->assertOk();
        $this->actingAs($admin)->delete(route('settings.workspace.destroy'), ['password' => 'password1', 'confirm_name' => $workspace->name])->assertForbidden();

        // Admins cannot remove or demote the owner, or change their own role.
        $this->actingAs($admin)->delete(route('settings.team.remove', $owner))->assertForbidden();
        $this->actingAs($admin)->put(route('settings.team.role', $admin), ['role' => 'viewer'])->assertForbidden();

        $this->actingAs($admin)->put(route('settings.team.role', $editor), ['role' => 'viewer'])->assertRedirect();
        $this->assertSame('viewer', $editor->fresh()->roleIn($workspace));

        $this->actingAs($admin)->delete(route('settings.team.remove', $viewer))->assertRedirect();
        $this->assertFalse($viewer->fresh()->belongsToWorkspace($workspace));
    }

    public function test_plan_team_limit_is_enforced(): void
    {
        [$owner, $workspace] = $this->ownerWithWorkspace();
        $workspace->plan->update(['limits' => array_merge($workspace->plan->limits, ['team_members' => 1])]);

        $this->actingAs($owner)->post(route('settings.team.invite'), ['email' => 'x@x.in', 'role' => 'editor'])
            ->assertSessionHasErrors('email');
    }

    public function test_owner_can_delete_workspace(): void
    {
        [$owner, $workspace] = $this->ownerWithWorkspace();
        $second = Workspace::factory()->create(['owner_id' => $owner->id]);
        $owner->switchWorkspace($workspace);

        $this->actingAs($owner)->delete(route('settings.workspace.destroy'), ['password' => 'password1', 'confirm_name' => $workspace->name])
            ->assertRedirect(route('dashboard'));

        $this->assertModelMissing($workspace);
        $this->assertSame($second->id, $owner->fresh()->current_workspace_id);
    }

    public function test_user_without_workspace_is_sent_to_create_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('workspaces.create'));
        $this->actingAs($user)->post(route('workspaces.store'), ['name' => 'Fresh'])->assertRedirect(route('onboarding.show'));
        $this->assertSame('owner', $user->fresh()->roleIn($user->fresh()->currentWorkspace));
    }
}

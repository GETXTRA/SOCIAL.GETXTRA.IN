<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_user_workspace_and_trial(): void
    {
        $plan = Plan::factory()->create(['trial_days' => 14]);

        $this->post(route('register'), [
            'name' => 'Asha Verma',
            'email' => 'Asha@Example.in',
            'workspace' => 'Asha Sweets',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertRedirect(route('onboarding.show'));

        $user = User::where('email', 'asha@example.in')->firstOrFail();
        $workspace = Workspace::where('owner_id', $user->id)->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Asha Sweets', $workspace->name);
        $this->assertSame($plan->id, $workspace->plan_id);
        $this->assertTrue($workspace->onTrial());
        $this->assertSame(14, $workspace->trialDaysLeft());
        $this->assertSame('owner', $user->roleIn($workspace));
        $this->assertSame($workspace->id, $user->current_workspace_id);
    }

    public function test_registration_requires_terms_and_strong_password(): void
    {
        $this->post(route('register'), [
            'name' => 'X', 'email' => 'x@example.in', 'workspace' => 'X',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['password', 'terms']);

        $this->assertGuest();
    }

    public function test_registration_can_be_disabled(): void
    {
        app(Settings::class)->set('auth.registration_enabled', false);

        $this->get(route('register'))->assertForbidden();
    }

    public function test_onboarding_is_required_then_dashboard_loads(): void
    {
        $plan = Plan::factory()->create();
        $user = User::factory()->create();
        Workspace::factory()->notOnboarded()->create(['owner_id' => $user->id, 'plan_id' => $plan->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));

        $this->actingAs($user)->post(route('onboarding.store'), [
            'name' => 'Renamed',
            'timezone' => 'Asia/Kolkata',
            'default_language' => 'hinglish',
            'brand_tone' => 'playful',
            'goals' => ['grow_followers', 'sell_products'],
        ])->assertRedirect(route('dashboard'));

        $workspace = $user->fresh()->currentWorkspace;
        $this->assertNotNull($workspace->onboarded_at);
        $this->assertSame('playful', $workspace->setting('brand_voice.tone'));

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Renamed');
    }

    public function test_login_and_logout(): void
    {
        [$user] = $this->ownerWithWorkspace(['email' => 'owner@example.in']);

        $this->post(route('login'), ['email' => 'OWNER@example.in', 'password' => 'password1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_and_audited(): void
    {
        [$user] = $this->ownerWithWorkspace();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_failed', 'user_id' => $user->id]);
    }

    public function test_login_is_rate_limited(): void
    {
        [$user] = $this->ownerWithWorkspace();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password1'])->assertStatus(429);
    }

    public function test_suspended_user_cannot_sign_in_and_is_logged_out(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $user->forceFill(['status' => 'suspended'])->save();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        [$user] = $this->ownerWithWorkspace();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
        // Unknown emails get the same response (no account enumeration).
        $this->post(route('password.email'), ['email' => 'nobody@example.in'])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newpassword9',
            'password_confirmation' => 'newpassword9',
        ])->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'newpassword9'])->assertRedirect(route('dashboard'));
    }

    public function test_email_verification_is_enforced_only_when_enabled(): void
    {
        [$user] = $this->ownerWithWorkspace(['email_verified_at' => null]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        app(Settings::class)->set('auth.require_email_verification', true);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    }
}

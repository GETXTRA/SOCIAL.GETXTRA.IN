<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_there_is_no_public_sign_up_or_email_password_reset(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@x.in'])->assertStatus(405);
        $this->get('/forgot-password')->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_root_redirects_to_login_or_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        [$user] = $this->ownerWithWorkspace();
        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_login_and_logout(): void
    {
        [$user] = $this->ownerWithWorkspace(['email' => 'owner@example.in']);

        $this->post(route('login'), ['email' => 'OWNER@example.in', 'password' => 'password1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Hello');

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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.system'))->assertRedirect(route('login'));
    }

    public function test_workspace_is_created_automatically_and_onboarding_runs_once(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));
        $this->assertCount(1, $admin->fresh()->workspaces);

        // Admin pages work before onboarding (needed to finish updates).
        $this->actingAs($admin)->get(route('admin.updates.index'))->assertOk();

        $this->actingAs($admin)->post(route('onboarding.store'), [
            'name' => 'Asha Sweets',
            'timezone' => 'Asia/Kolkata',
            'default_language' => 'hinglish',
            'brand_tone' => 'playful',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Asha Sweets');
        $this->assertCount(1, $admin->fresh()->workspaces);
        $this->assertSame('playful', $admin->fresh()->currentWorkspace->setting('brand_voice.tone'));
    }

    public function test_cli_password_reset(): void
    {
        [$user] = $this->ownerWithWorkspace(['email' => 'me@example.in']);
        $user->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();

        $this->artisan('socialxtra:reset-password', ['email' => 'me@example.in', '--disable-2fa' => true])
            ->expectsQuestion('New password', 'newpassword9')
            ->expectsQuestion('Confirm password', 'newpassword9')
            ->assertSuccessful();

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
        $this->post(route('login'), ['email' => 'me@example.in', 'password' => 'newpassword9'])->assertRedirect(route('dashboard'));

        $this->artisan('socialxtra:reset-password', ['email' => 'nobody@example.in'])->assertFailed();
    }

    public function test_pages_are_hidden_from_search_engines(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('<meta name="robots" content="noindex, nofollow, noarchive">', false);

        $this->assertStringContainsString('Disallow: /', file_get_contents(public_path('robots.txt')));
    }
}

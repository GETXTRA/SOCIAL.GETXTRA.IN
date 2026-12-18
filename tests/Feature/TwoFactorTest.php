<?php

namespace Tests\Feature;

use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function enableTwoFactor($user): string
    {
        $this->actingAs($user)->post(route('settings.two-factor.enable'), ['password' => 'password1'])->assertRedirect();

        $secret = $user->fresh()->two_factor_secret;
        $totp = app(Totp::class);

        $this->actingAs($user)->post(route('settings.two-factor.confirm'), [
            'code' => $totp->codeAt($secret, $totp->timestep() - 1),
        ])->assertSessionHas('recovery_codes');

        return $secret;
    }

    public function test_user_can_enable_two_factor_and_secret_is_encrypted(): void
    {
        [$user] = $this->ownerWithWorkspace();

        $secret = $this->enableTwoFactor($user);

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertCount(8, $user->two_factor_recovery_codes);
        $this->assertDatabaseMissing('users', ['id' => $user->id, 'two_factor_secret' => $secret]);
    }

    public function test_confirm_rejects_wrong_code(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->actingAs($user)->post(route('settings.two-factor.enable'), ['password' => 'password1']);

        $this->actingAs($user)->post(route('settings.two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_enabling_requires_password(): void
    {
        [$user] = $this->ownerWithWorkspace();

        $this->actingAs($user)->post(route('settings.two-factor.enable'), ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_login_requires_valid_totp_and_blocks_replay(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $secret = $this->enableTwoFactor($user);
        auth()->logout();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password1'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $this->post(route('two-factor.login'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $totp = app(Totp::class);
        $code = $totp->codeAt($secret, $totp->timestep());
        $this->post(route('two-factor.login'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        // Same code cannot be used again.
        auth()->logout();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password1']);
        $this->post(route('two-factor.login'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_once(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->enableTwoFactor($user);
        $recovery = $user->fresh()->two_factor_recovery_codes[0];
        auth()->logout();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password1']);
        $this->post(route('two-factor.login'), ['recovery_code' => $recovery])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($recovery, $user->fresh()->two_factor_recovery_codes);

        auth()->logout();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password1']);
        $this->post(route('two-factor.login'), ['recovery_code' => $recovery])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_challenge_without_pending_login_redirects(): void
    {
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
        $this->post(route('two-factor.login'), ['code' => '123456'])->assertRedirect(route('login'));
    }

    public function test_disable_two_factor(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->enableTwoFactor($user);

        $this->actingAs($user)->delete(route('settings.two-factor.disable'), ['password' => 'password1'])->assertRedirect();
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }
}

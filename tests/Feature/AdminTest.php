<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public static function adminPages(): array
    {
        return collect([
            'admin.dashboard', 'admin.users.index', 'admin.workspaces.index', 'admin.plans.index', 'admin.plans.create',
            'admin.blog.index', 'admin.blog.create', 'admin.settings.edit', 'admin.system', 'admin.audit', 'admin.messages', 'admin.deletions',
        ])->mapWithKeys(fn ($r) => [$r => [$r]])->all();
    }

    #[DataProvider('adminPages')]
    public function test_super_admin_pages_render(string $route): void
    {
        $this->ownerWithWorkspace();
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get(route($route))->assertOk();
    }

    #[DataProvider('adminPages')]
    public function test_regular_users_are_forbidden(string $route): void
    {
        [$user] = $this->ownerWithWorkspace();

        $this->actingAs($user)->get(route($route))->assertForbidden();
    }

    public function test_admin_can_suspend_and_reactivate_user(): void
    {
        $admin = User::factory()->superAdmin()->create();
        [$user] = $this->ownerWithWorkspace();

        $this->actingAs($admin)->put(route('admin.users.status', $user), ['status' => 'suspended'])->assertRedirect();
        $this->assertTrue($user->fresh()->isSuspended());
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.user_suspended', 'subject_id' => $user->id]);

        $this->actingAs($admin)->put(route('admin.users.status', $user), ['status' => 'active']);
        $this->assertFalse($user->fresh()->isSuspended());
    }

    public function test_admin_cannot_suspend_self(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->put(route('admin.users.status', $admin), ['status' => 'suspended'])->assertForbidden();
    }

    public function test_admin_creates_plan_and_default_flag_is_exclusive(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $old = Plan::factory()->create(['is_default' => true]);

        $this->actingAs($admin)->post(route('admin.plans.store'), [
            'name' => 'Pro', 'slug' => 'pro', 'price_monthly' => '999.50', 'price_yearly' => '9999',
            'currency' => 'INR', 'trial_days' => 7, 'sort_order' => 1,
            'features' => ['ai_studio', 'inbox'],
            'limits' => ['social_accounts' => 5, 'team_members' => 3, 'scheduled_posts' => -1, 'ai_credits' => 500, 'storage_mb' => 2048],
            'is_active' => '1', 'is_default' => '1',
        ])->assertRedirect(route('admin.plans.index'));

        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $this->assertSame(99950, $plan->price_monthly);
        $this->assertSame(-1, $plan->limit('scheduled_posts'));
        $this->assertTrue($plan->is_default);
        $this->assertFalse($old->fresh()->is_default);
    }

    public function test_plan_in_use_cannot_be_deleted(): void
    {
        $admin = User::factory()->superAdmin()->create();
        [, $workspace] = $this->ownerWithWorkspace();

        $this->actingAs($admin)->delete(route('admin.plans.destroy', $workspace->plan))->assertSessionHasErrors('plan');
        $this->assertModelExists($workspace->plan);
    }

    public function test_settings_are_saved_and_secrets_encrypted(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'brand_name' => 'BrandX',
            'trial_days' => 7,
            'mail_mailer' => 'log',
            'meta_app_id' => '123456',
            'meta_app_secret' => 'super-secret-value',
            'registration_enabled' => '1',
        ])->assertRedirect();

        $settings = app(Settings::class);
        $settings->flush();
        $this->assertSame('BrandX', $settings->get('brand.name'));
        $this->assertSame('super-secret-value', $settings->get('meta.app_secret'));
        $this->assertDatabaseMissing('settings', ['key' => 'meta.app_secret', 'value' => 'super-secret-value']);

        // Blank secret input keeps the stored value.
        $this->actingAs($admin)->put(route('admin.settings.update'), ['brand_name' => 'BrandX', 'trial_days' => 7, 'mail_mailer' => 'log', 'meta_app_secret' => '']);
        $settings->flush();
        $this->assertSame('super-secret-value', $settings->get('meta.app_secret'));
    }

    public function test_maintenance_mode_blocks_everyone_but_super_admins(): void
    {
        $admin = User::factory()->superAdmin()->create();
        [$user] = $this->ownerWithWorkspace();
        app(Settings::class)->setMany(['maintenance.enabled' => true, 'maintenance.message' => 'Back at 6pm']);

        $this->get(route('home'))->assertStatus(503)->assertSee('Back at 6pm');
        $this->get(route('login'))->assertOk();
        $this->actingAs($user)->get(route('dashboard'))->assertStatus(503);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }
}

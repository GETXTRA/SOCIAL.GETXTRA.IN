<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return collect([
            'dashboard', 'settings.workspace', 'settings.profile', 'settings.security',
            'admin.settings.edit', 'admin.system', 'admin.updates.index', 'admin.audit', 'admin.deletions',
        ])->mapWithKeys(fn ($r) => [$r => [$r]])->all();
    }

    #[DataProvider('pages')]
    public function test_app_pages_render(string $route): void
    {
        [$admin] = $this->ownerWithWorkspace();

        $this->actingAs($admin)->get(route($route))->assertOk();
    }

    public function test_removed_saas_pages_are_gone(): void
    {
        [$admin] = $this->ownerWithWorkspace();

        foreach (['/pricing', '/features', '/blog', '/contact', '/admin/users', '/admin/plans', '/settings/team', '/refund-policy'] as $url) {
            $this->actingAs($admin)->get($url)->assertNotFound();
        }

        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/system');
    }

    public function test_non_admin_cannot_open_system_pages(): void
    {
        $user = User::factory()->create();
        Workspace::factory()->create(['owner_id' => $user->id]);

        $this->actingAs($user)->get(route('admin.system'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.updates.index'))->assertForbidden();
    }

    public function test_settings_are_saved_and_secrets_encrypted(): void
    {
        [$admin] = $this->ownerWithWorkspace();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'brand_name' => 'BrandX',
            'meta_app_id' => '123456',
            'meta_app_secret' => 'super-secret-value',
        ])->assertRedirect();

        $settings = app(Settings::class);
        $settings->flush();
        $this->assertSame('BrandX', $settings->get('brand.name'));
        $this->assertSame('super-secret-value', $settings->get('meta.app_secret'));
        $this->assertDatabaseMissing('settings', ['key' => 'meta.app_secret', 'value' => 'super-secret-value']);

        // Blank secret input keeps the stored value.
        $this->actingAs($admin)->put(route('admin.settings.update'), ['brand_name' => 'BrandX', 'meta_app_secret' => '']);
        $settings->flush();
        $this->assertSame('super-secret-value', $settings->get('meta.app_secret'));
    }

    public function test_maintenance_mode_blocks_everyone_but_the_admin(): void
    {
        [$admin] = $this->ownerWithWorkspace();
        app(Settings::class)->setMany(['maintenance.enabled' => true, 'maintenance.message' => 'Back at 6pm']);

        $this->get(route('legal.privacy'))->assertStatus(503)->assertSee('Back at 6pm');
        $this->get(route('login'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    }

    public function test_dashboard_checklist_tracks_meta_credentials(): void
    {
        [$admin] = $this->ownerWithWorkspace();

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Add your Meta app ID and secret');
    }
}

<?php

namespace Tests\Feature;

use App\Support\Installer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        @unlink(Installer::markerPath());
    }

    public function test_redirects_to_installer_until_installed(): void
    {
        config(['socialxtra.installed' => false]);

        $this->get('/')->assertRedirect(route('install.welcome'));
        $this->get('/login')->assertRedirect(route('install.welcome'));
        $this->get(route('install.welcome'))->assertOk()->assertSee('PHP');
    }

    public function test_installer_is_locked_after_install(): void
    {
        config(['socialxtra.installed' => true]);

        $this->get(route('install.welcome'))->assertNotFound();
        $this->post(route('install.admin.save'), [])->assertNotFound();
        $this->post(route('install.database.save'), [])->assertNotFound();
    }

    public function test_admin_step_requires_database_step(): void
    {
        config(['socialxtra.installed' => false]);

        $this->get(route('install.admin'))->assertRedirect(route('install.database'));
    }

    public function test_admin_step_creates_super_admin_and_marks_installed(): void
    {
        config(['socialxtra.installed' => false]);

        $this->withSession(['install.database_ready' => true])
            ->post(route('install.admin.save'), [
                'site_name' => 'My Social',
                'name' => 'Admin',
                'email' => 'Admin@Example.com',
                'password' => 'Secret12345A',
                'password_confirmation' => 'Secret12345A',
            ])
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'admin@example.com', 'is_super_admin' => true]);
        $this->assertFileExists(Installer::markerPath());

        @unlink(Installer::markerPath());
    }
}

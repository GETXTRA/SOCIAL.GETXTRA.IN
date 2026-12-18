<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use App\Support\Updates\UpdateException;
use App\Support\Updates\Updater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class UpdaterTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://api.github.com/repos/GETXTRA/SOCIAL.GETXTRA.IN';

    private string $root;

    private string $base;

    private string $work;

    protected function setUp(): void
    {
        parent::setUp();

        // The fake installation below is on 0.1.0; releases in these tests are 0.2.0.
        config(['socialxtra.version' => '0.1.0']);

        $this->root = sys_get_temp_dir().'/sx-updater-'.uniqid();
        $this->base = $this->root.'/app';
        $this->work = $this->root.'/work';

        // A fake "installed" application.
        $this->writeFiles($this->base, [
            'artisan' => 'old',
            'composer.json' => '{}',
            'config/socialxtra.php' => "<?php return ['version' => '0.1.0'];",
            'public/index.php' => 'old index',
            'vendor/autoload.php' => 'old autoload',
            'vendor/stale/old.php' => 'stale',
            'app/Old.php' => 'old',
            '.env' => 'APP_KEY=keep-me',
            'storage/app/customer-upload.txt' => 'customer data',
        ]);

        $this->app->instance(Updater::class, new Updater(app(Settings::class), $this->base, $this->work));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    private function writeFiles(string $dir, array $files): void
    {
        foreach ($files as $path => $content) {
            File::ensureDirectoryExists(dirname($dir.'/'.$path));
            file_put_contents($dir.'/'.$path, $content);
        }
    }

    private function package(string $version = '0.2.0', array $extra = [], bool $manifest = true): string
    {
        $path = $this->root.'/pkg-'.uniqid().'.zip';
        File::ensureDirectoryExists($this->root);
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $names = [];
        foreach (array_merge([
            'artisan' => 'new',
            'composer.json' => '{}',
            'config/socialxtra.php' => "<?php return ['version' => '{$version}'];",
            'public/index.php' => 'new index',
            'vendor/autoload.php' => 'new autoload',
            'app/New.php' => 'new',
            '.env' => 'APP_KEY=from-package',
            'storage/app/from-package.txt' => 'nope',
        ], $extra) as $name => $content) {
            $zip->addFromString($name, $content);
            $names[] = $name;
        }
        if ($manifest) {
            $zip->addFromString(Updater::MANIFEST, implode("\n", $names));
        }
        $zip->close();

        return $path;
    }

    private function fakeGitHub(string $zipPath, string $tag = 'v0.2.0', ?string $checksum = null, array $release = []): void
    {
        $bytes = file_get_contents($zipPath);
        $checksum ??= hash('sha256', $bytes);

        Http::fake([
            self::API.'/releases/latest' => Http::response(array_merge([
                'tag_name' => $tag,
                'name' => "SocialXTRA {$tag}",
                'body' => "## What's new\n- Faster calendar",
                'draft' => false,
                'prerelease' => false,
                'published_at' => now()->toIso8601String(),
                'html_url' => 'https://github.com/GETXTRA/SOCIAL.GETXTRA.IN/releases/tag/'.$tag,
                'assets' => [
                    ['name' => 'socialxtra-cpanel.zip', 'url' => self::API.'/releases/assets/1', 'size' => strlen($bytes)],
                    ['name' => 'socialxtra-cpanel.zip.sha256', 'url' => self::API.'/releases/assets/2', 'size' => 90],
                ],
            ], $release)),
            self::API.'/releases/assets/1' => fn ($request) => self::asset($request, $bytes, ['name' => 'socialxtra-cpanel.zip', 'digest' => 'sha256:'.hash('sha256', $bytes)]),
            self::API.'/releases/assets/2' => fn ($request) => self::asset($request, $checksum.'  socialxtra-cpanel.zip', ['name' => 'socialxtra-cpanel.zip.sha256']),
        ]);
    }

    /**
     * Like GitHub: the raw file only when Accept is exactly octet-stream,
     * otherwise the asset's JSON metadata.
     */
    private static function asset($request, string $bytes, array $metadata)
    {
        return $request->header('Accept') === ['application/octet-stream']
            ? Http::response($bytes)
            : Http::response($metadata);
    }

    private function updater(): Updater
    {
        return app(Updater::class);
    }

    public function test_check_detects_newer_release_and_notifies_admins_once(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->fakeGitHub($this->package());

        $release = $this->updater()->check();
        $this->updater()->check();

        $this->assertSame('0.2.0', $release->version);
        $this->assertTrue($this->updater()->updateAvailable());
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_same_version_is_not_an_update(): void
    {
        $this->fakeGitHub($this->package('0.1.0'), 'v0.1.0');
        $this->updater()->check();
        $this->assertFalse($this->updater()->updateAvailable());
    }

    public function test_prereleases_are_ignored(): void
    {
        $this->fakeGitHub($this->package(), 'v0.2.0', release: ['prerelease' => true]);
        $this->assertNull($this->updater()->check());
        $this->assertFalse($this->updater()->updateAvailable());
    }

    public function test_install_replaces_code_and_preserves_env_and_storage(): void
    {
        $this->fakeGitHub($this->package());
        $release = $this->updater()->check();

        $backup = $this->updater()->install($release);

        $this->assertSame('new', file_get_contents($this->base.'/artisan'));
        $this->assertFileExists($this->base.'/app/New.php');
        $this->assertSame('new autoload', file_get_contents($this->base.'/vendor/autoload.php'));
        $this->assertFileDoesNotExist($this->base.'/vendor/stale/old.php');
        $this->assertSame('APP_KEY=keep-me', file_get_contents($this->base.'/.env'));
        $this->assertFileExists($this->base.'/storage/app/customer-upload.txt');
        $this->assertFileDoesNotExist($this->base.'/storage/app/from-package.txt');
        $this->assertEmpty(glob($this->base.'/vendor.old-*'));

        // Backup holds the previous code but never secrets or customer files.
        $zip = new ZipArchive;
        $zip->open($backup);
        $this->assertSame('old', $zip->getFromName('artisan'));
        $this->assertSame('stale', $zip->getFromName('vendor/stale/old.php'));
        $this->assertFalse($zip->locateName('.env'));
        $this->assertFalse($zip->locateName('storage/app/customer-upload.txt'));
        $zip->close();

        $settings = app(Settings::class);
        $this->assertSame('0.2.0', $this->updater()->pendingFinalize());
        $this->assertTrue($settings->bool('maintenance.enabled'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'system.update_applied']);
    }

    public function test_finalize_runs_migrations_and_leaves_maintenance(): void
    {
        $this->fakeGitHub($this->package());
        $this->updater()->install($this->updater()->check());

        $this->updater()->finalize();

        $settings = app(Settings::class);
        $this->assertNull($this->updater()->pendingFinalize());
        $this->assertFalse($settings->bool('maintenance.enabled'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'system.update_finalized']);
    }

    public function test_finalize_removes_files_deleted_between_versions(): void
    {
        $this->writeFiles($this->base, ['public/build/assets/old-123.js' => 'old', 'public/uploads/logo.png' => 'mine', 'bootstrap/cache/config.php' => 'cache']);
        $this->fakeGitHub($this->package());
        $this->updater()->install($this->updater()->check());

        $this->updater()->finalize();

        $this->assertFileDoesNotExist($this->base.'/app/Old.php');
        $this->assertFileDoesNotExist($this->base.'/public/build/assets/old-123.js');
        $this->assertFileExists($this->base.'/app/New.php');
        $this->assertFileExists($this->base.'/public/uploads/logo.png');
        $this->assertFileExists($this->base.'/bootstrap/cache/config.php');
        $this->assertFileExists($this->base.'/storage/app/customer-upload.txt');
        $this->assertSame('APP_KEY=keep-me', file_get_contents($this->base.'/.env'));
    }

    public function test_no_cleanup_without_a_manifest(): void
    {
        $this->fakeGitHub($this->package(manifest: false));
        $this->updater()->install($this->updater()->check());

        $this->updater()->finalize();

        $this->assertFileExists($this->base.'/app/Old.php');
    }

    public function test_download_requests_raw_file_from_github(): void
    {
        $this->fakeGitHub($this->package());
        $this->updater()->install($this->updater()->check());

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/releases/assets/1') && $request->header('Accept') === ['application/octet-stream']);
        $this->assertSame('new', file_get_contents($this->base.'/artisan'));
    }

    public function test_finalize_keeps_maintenance_mode_the_admin_turned_on(): void
    {
        app(Settings::class)->set('maintenance.enabled', true);
        app(Settings::class)->set('updates.pending_finalize', '0.1.0');

        $this->updater()->finalize();

        $this->assertTrue(app(Settings::class)->bool('maintenance.enabled'));
    }

    public function test_manual_upload_is_detected_and_finalized(): void
    {
        $this->assertNull($this->updater()->pendingFinalize());

        // Simulate extracting a package by hand: manifest present, files in place.
        $this->writeFiles($this->base, [Updater::MANIFEST => "artisan\ncomposer.json\nconfig/socialxtra.php\npublic/index.php\nvendor/autoload.php\napp/New.php\nmissing/file.php"]);
        $this->assertNull($this->updater()->pendingFinalize(), 'incomplete extraction must wait');

        $this->writeFiles($this->base, ['app/New.php' => 'new', 'missing/file.php' => 'x']);
        $this->assertSame('0.1.0', $this->updater()->pendingFinalize());

        $this->artisan('socialxtra:update', ['--finalize' => true])->assertSuccessful();

        $this->assertNull($this->updater()->pendingFinalize());
        $this->assertFileDoesNotExist($this->base.'/app/Old.php');
        $this->assertFileExists($this->base.'/app/New.php');
    }

    public function test_checksum_mismatch_is_rejected_and_nothing_changes(): void
    {
        $this->fakeGitHub($this->package(), checksum: str_repeat('a', 64));

        try {
            $this->updater()->install($this->updater()->check());
            $this->fail('Expected checksum failure');
        } catch (UpdateException $e) {
            $this->assertStringContainsString('Checksum mismatch', $e->getMessage());
        }

        $this->assertSame('old', file_get_contents($this->base.'/artisan'));
        $this->assertNull($this->updater()->pendingFinalize());
        $this->assertFalse(app(Settings::class)->bool('maintenance.enabled'));
    }

    public function test_zip_slip_paths_are_rejected(): void
    {
        $this->fakeGitHub($this->package(extra: ['../../escaped.php' => '<?php evil();']));

        $this->expectException(UpdateException::class);
        $this->expectExceptionMessage('unsafe path');

        try {
            $this->updater()->install($this->updater()->check());
        } finally {
            $this->assertFileDoesNotExist($this->root.'/escaped.php');
            $this->assertSame('old', file_get_contents($this->base.'/artisan'));
        }
    }

    public function test_package_with_wrong_version_or_missing_files_is_rejected(): void
    {
        $this->fakeGitHub($this->package('0.9.9'));

        $this->expectException(UpdateException::class);
        $this->expectExceptionMessage('does not match');

        $this->updater()->install($this->updater()->check());
    }

    public function test_restore_brings_back_previous_code(): void
    {
        $this->fakeGitHub($this->package());
        $backup = basename($this->updater()->install($this->updater()->check()));
        $this->updater()->finalize();

        $this->updater()->restore($backup);
        $this->updater()->finalize();

        $this->assertSame('old', file_get_contents($this->base.'/artisan'));
        $this->assertFileExists($this->base.'/app/Old.php');
        $this->assertSame('old autoload', file_get_contents($this->base.'/vendor/autoload.php'));
        $this->assertSame('APP_KEY=keep-me', file_get_contents($this->base.'/.env'));
    }

    public function test_backup_names_cannot_escape_the_backup_folder(): void
    {
        $this->expectException(UpdateException::class);

        $this->updater()->backupPath('../../.env');
    }

    public function test_admin_flow_check_install_finalize(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->fakeGitHub($this->package());

        $this->actingAs($admin)->get(route('admin.updates.index'))->assertOk()->assertSee('v0.1.0');
        $this->actingAs($admin)->post(route('admin.updates.check'))->assertSessionHas('status', 'Version 0.2.0 is available.');
        $this->actingAs($admin)->get(route('admin.updates.index'))->assertOk()->assertSee('Faster calendar')->assertSee('Install update');

        $this->actingAs($admin)->post(route('admin.updates.install'), ['confirm_version' => 'wrong'])->assertSessionHasErrors('confirm_version');
        $this->assertSame('old', file_get_contents($this->base.'/artisan'));

        $this->actingAs($admin)->post(route('admin.updates.install'), ['confirm_version' => '0.2.0'])->assertRedirect(route('admin.updates.index'));
        $this->actingAs($admin)->get(route('admin.updates.index'))->assertSee('Finishing update to 0.2.0');

        $this->actingAs($admin)->post(route('admin.updates.finalize'))->assertSessionHas('status');
        $this->assertNull($this->updater()->pendingFinalize());
    }

    public function test_update_settings_store_token_encrypted(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->put(route('admin.updates.settings'), ['repository' => 'bad repo'])->assertSessionHasErrors('repository');

        $this->actingAs($admin)->put(route('admin.updates.settings'), [
            'repository' => 'acme/socialxtra-fork', 'github_token' => 'github_pat_secret', 'auto_install' => '1',
        ])->assertSessionHas('status');

        $settings = app(Settings::class);
        $settings->flush();
        $this->assertSame('acme/socialxtra-fork', $this->updater()->repository());
        $this->assertSame('github_pat_secret', $settings->get('updates.github_token'));
        $this->assertTrue($settings->bool('updates.auto_install'));
        $this->assertDatabaseMissing('settings', ['value' => 'github_pat_secret']);
    }

    public function test_regular_users_cannot_use_updater(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.updates.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.updates.install'), ['confirm_version' => '0.2.0'])->assertForbidden();
        $this->actingAs($user)->post(route('admin.updates.restore'), ['backup' => 'x'])->assertForbidden();
    }

    public function test_scheduled_check_only_installs_when_auto_update_is_on(): void
    {
        $this->fakeGitHub($this->package());

        $this->artisan('socialxtra:update', ['--check' => true])->assertSuccessful();
        $this->assertSame('old', file_get_contents($this->base.'/artisan'));

        app(Settings::class)->set('updates.auto_install', true);
        $this->artisan('socialxtra:update', ['--check' => true])->assertSuccessful();
        $this->assertSame('new', file_get_contents($this->base.'/artisan'));

        $this->artisan('socialxtra:update', ['--finalize' => true])->assertSuccessful();
        $this->assertNull($this->updater()->pendingFinalize());
    }
}

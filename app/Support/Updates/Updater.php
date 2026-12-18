<?php

namespace App\Support\Updates;

use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Audit;
use App\Support\Settings;
use FilesystemIterator;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;
use ZipArchive;

/**
 * Self-updater that installs release packages published on GitHub Releases.
 *
 * Flow: check() → install() [backup, download, verify, extract, copy files]
 *       → finalize() in a NEW request/process [migrate, clear caches].
 *
 * Finalize runs separately because the PHP process that copied the files
 * still has the old classes loaded.
 */
class Updater
{
    /** Paths (relative to the app root) that an update must never overwrite. */
    public const PRESERVE = [
        '.env',
        '.git',
        'storage',
        'node_modules',
        'bootstrap/cache',
        'public/storage',
        'public/uploads',
        'database/database.sqlite',
    ];

    /** Files a package must contain to be considered a valid SocialXTRA build. */
    public const REQUIRED_FILES = ['artisan', 'composer.json', 'config/socialxtra.php', 'public/index.php', 'vendor/autoload.php'];

    /** File list shipped in every package; used to remove files deleted between versions. */
    public const MANIFEST = '.release-manifest';

    /** Folders that belong entirely to the application and may be cleaned up. */
    public const MANAGED_DIRS = ['app', 'bootstrap', 'config', 'database/factories', 'database/migrations', 'database/seeders', 'lang', 'public/build', 'resources', 'routes'];

    private const MAX_UNPACKED_BYTES = 750 * 1024 * 1024;

    private const KEEP_BACKUPS = 3;

    private string $basePath;

    private string $workPath;

    public function __construct(private readonly Settings $settings, ?string $basePath = null, ?string $workPath = null)
    {
        $this->basePath = rtrim($basePath ?? base_path(), '/');
        $this->workPath = rtrim($workPath ?? storage_path('app/updates'), '/');
    }

    public function currentVersion(): string
    {
        return (string) config('socialxtra.version');
    }

    public function repository(): string
    {
        return (string) $this->settings->get('updates.repository', config('socialxtra.updates.repository'));
    }

    public function assetName(): string
    {
        return (string) config('socialxtra.updates.asset');
    }

    public function latest(): ?Release
    {
        $data = json_decode((string) $this->settings->get('updates.latest'), true);

        return is_array($data) ? Release::fromArray($data) : null;
    }

    public function updateAvailable(): bool
    {
        $latest = $this->latest();

        return $latest !== null && version_compare($latest->version, $this->currentVersion(), '>');
    }

    /**
     * Version waiting for finalize(): set by install(), or detected when a
     * new package was extracted by hand (cPanel File Manager) and its files
     * are all in place.
     */
    public function pendingFinalize(): ?string
    {
        if ($pending = $this->settings->get('updates.pending_finalize')) {
            return $pending;
        }

        $current = $this->currentVersion();

        if ($this->settings->get('updates.installed_version') === $current || ! is_file($this->basePath.'/'.self::MANIFEST)) {
            return null;
        }

        foreach (file($this->basePath.'/'.self::MANIFEST, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $file) {
            if (! $this->isPreserved($file) && ! is_file($this->basePath.'/'.$file)) {
                return null; // extraction still in progress or incomplete
            }
        }

        return $current;
    }

    /**
     * Ask GitHub for the newest stable release and cache the result.
     * Notifies super admins once per new version.
     */
    public function check(): ?Release
    {
        $repo = $this->repository();

        if (! preg_match('#^[A-Za-z0-9_.\-]+/[A-Za-z0-9_.\-]+$#', $repo)) {
            throw new UpdateException(__('The update repository must look like owner/name.'));
        }

        $response = $this->github()->get("https://api.github.com/repos/{$repo}/releases/latest");

        if ($response->status() === 404) {
            $release = null;
        } elseif ($response->failed()) {
            throw new UpdateException(__('GitHub returned HTTP :status while checking for updates.', ['status' => $response->status()]));
        } else {
            $release = Release::fromGitHub((array) $response->json(), $this->assetName());
        }

        $this->settings->setMany([
            'updates.latest' => $release ? json_encode($release->toArray()) : null,
            'updates.checked_at' => now()->toIso8601String(),
        ]);

        if ($release && $this->updateAvailable() && $this->settings->get('updates.notified_version') !== $release->version) {
            $this->settings->set('updates.notified_version', $release->version);
            $this->notifyAdmins(
                __('Update available: :version', ['version' => $release->version]),
                __('You are on :current. Open Admin → Updates to install it.', ['current' => $this->currentVersion()]),
            );
        }

        return $release;
    }

    /**
     * Download, verify and apply a release. Leaves the site in maintenance
     * mode until finalize() runs.
     *
     * @return string Path to the code backup taken before applying
     */
    public function install(Release $release, ?int $userId = null): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new UpdateException(__('The PHP zip extension is required for updates.'));
        }

        if ($this->pendingFinalize()) {
            throw new UpdateException(__('A previous update is waiting to be finalized.'));
        }

        $lock = Cache::lock('socialxtra:update', 900);
        if (! $lock->get()) {
            throw new UpdateException(__('Another update is already running.'));
        }

        @set_time_limit(0);
        ignore_user_abort(true);

        $staging = $this->workPath.'/staging';
        $zipPath = $this->workPath.'/'.$release->version.'.zip';

        try {
            File::ensureDirectoryExists($this->workPath);
            $this->assertDiskSpace($release->assetSize);

            $this->download($release->assetApiUrl, $zipPath);

            if ($release->assetSize > 0 && filesize($zipPath) !== $release->assetSize) {
                throw new UpdateException(__('Download incomplete: got :got bytes, expected :expected.', ['got' => filesize($zipPath), 'expected' => $release->assetSize]));
            }

            $this->verifyChecksum($release, $zipPath);

            File::deleteDirectory($staging);
            $root = $this->extract($zipPath, $staging);
            $this->assertValidPackage($root, $release->version);

            $backup = $this->backup();
            $this->enterMaintenance();

            $this->apply($root);

            $this->settings->set('updates.pending_finalize', $release->version);
            Audit::log('system.update_applied', null, ['from' => $this->currentVersion(), 'to' => $release->version, 'backup' => basename($backup)], workspaceId: null, userId: $userId);

            return $backup;
        } catch (Throwable $e) {
            $this->settings->set('updates.last_error', $e->getMessage());
            Audit::log('system.update_failed', null, ['to' => $release->version, 'error' => $e->getMessage()], workspaceId: null, userId: $userId);

            throw $e instanceof UpdateException ? $e : new UpdateException($e->getMessage(), 0, $e);
        } finally {
            File::deleteDirectory($staging);
            @unlink($zipPath);
            $lock->release();
        }
    }

    /**
     * Second stage, run in a fresh request or process: database migrations,
     * cache clearing and leaving maintenance mode.
     */
    public function finalize(?int $userId = null): string
    {
        $version = $this->pendingFinalize() ?? $this->currentVersion();

        $removed = $this->removeStaleFiles();

        Artisan::call('migrate', ['--force' => true]);
        $output = trim(Artisan::output());

        try {
            Artisan::call('optimize:clear');
        } catch (Throwable $e) {
            report($e);
        }

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        $this->settings->setMany([
            'updates.pending_finalize' => null,
            'updates.last_error' => null,
            'updates.installed_at' => now()->toIso8601String(),
            'updates.installed_version' => $this->currentVersion(),
        ]);
        $this->leaveMaintenance();

        Audit::log('system.update_finalized', null, ['version' => $version, 'migrations' => $output, 'removed_files' => $removed], workspaceId: null, userId: $userId);
        $this->notifyAdmins(__('Updated to :version', ['version' => $version]), __('The update finished and the database is up to date.'));

        return $version;
    }

    /**
     * Restore application code from a backup taken before an update.
     * Database migrations are not reverted.
     */
    public function restore(string $backupName, ?int $userId = null): void
    {
        $path = $this->backupPath($backupName);
        $staging = $this->workPath.'/staging';

        $lock = Cache::lock('socialxtra:update', 900);
        if (! $lock->get()) {
            throw new UpdateException(__('Another update is already running.'));
        }

        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            File::deleteDirectory($staging);
            $root = $this->extract($path, $staging);
            $this->assertValidPackage($root, null);

            $this->enterMaintenance();
            $this->apply($root);
            $this->settings->set('updates.pending_finalize', $this->packageVersion($root) ?? 'restored');

            Audit::log('system.update_restored', null, ['backup' => $backupName], workspaceId: null, userId: $userId);
        } finally {
            File::deleteDirectory($staging);
            $lock->release();
        }
    }

    /**
     * @return list<array{name: string, size: int, time: int}>
     */
    public function backups(): array
    {
        $dir = $this->workPath.'/backups';

        if (! is_dir($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.zip'))
            ->map(fn ($f) => ['name' => $f->getFilename(), 'size' => $f->getSize(), 'time' => $f->getMTime()])
            ->sortByDesc('time')
            ->values()
            ->all();
    }

    public function backupPath(string $name): string
    {
        if (! preg_match('/^backup-[A-Za-z0-9.\-]+\.zip$/', $name) || ! is_file($path = $this->workPath.'/backups/'.$name)) {
            throw new UpdateException(__('Backup not found.'));
        }

        return $path;
    }

    // ---------------------------------------------------------------------

    /**
     * The Accept header is set once here: withHeaders() merges rather than
     * replaces, and GitHub returns JSON metadata instead of the file when
     * both JSON and octet-stream are listed.
     */
    private function github(string $accept = 'application/vnd.github+json'): PendingRequest
    {
        $request = Http::withHeaders([
            'Accept' => $accept,
            'X-GitHub-Api-Version' => '2022-11-28',
            'User-Agent' => 'SocialXTRA-Updater/'.$this->currentVersion(),
        ])->timeout(20)->retry(2, 500, throw: false);

        if ($token = $this->settings->get('updates.github_token')) {
            $request = $request->withToken($token);
        }

        return $request;
    }

    /**
     * Download a release asset through the GitHub API. Works for public and
     * private repositories. Guzzle drops the Authorization header when GitHub
     * redirects to its storage host.
     */
    private function download(string $assetApiUrl, string $target): void
    {
        if (! str_starts_with($assetApiUrl, 'https://api.github.com/')) {
            throw new UpdateException(__('Refusing to download an update from an unexpected URL.'));
        }

        $response = $this->github('application/octet-stream')
            ->timeout(600)
            ->get($assetApiUrl);

        if ($response->failed()) {
            throw new UpdateException(__('Downloading the update failed (HTTP :status).', ['status' => $response->status()]));
        }

        $in = $response->toPsrResponse()->getBody();
        $out = fopen($target, 'wb');
        if ($out === false) {
            throw new UpdateException(__('Cannot write to :path.', ['path' => $this->workPath]));
        }

        while (! $in->eof()) {
            fwrite($out, $in->read(1024 * 1024));
        }
        fclose($out);
    }

    private function verifyChecksum(Release $release, string $zipPath): void
    {
        $expected = $release->assetDigest;

        if ($release->checksumApiUrl) {
            $response = $this->github('application/octet-stream')->get($release->checksumApiUrl);
            if ($response->successful() && preg_match('/\b([a-f0-9]{64})\b/i', $response->body(), $m)) {
                $expected = strtolower($m[1]);
            }
        }

        if ($expected === null) {
            throw new UpdateException(__('The release has no SHA-256 checksum, so it cannot be verified.'));
        }

        if (! hash_equals($expected, hash_file('sha256', $zipPath))) {
            throw new UpdateException(__('Checksum mismatch: the downloaded package is corrupted or has been tampered with.'));
        }
    }

    /**
     * Extract with zip-slip and zip-bomb protection. Returns the package root
     * (the archive itself, or its single top-level folder).
     */
    private function extract(string $zipPath, string $staging): string
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new UpdateException(__('The update package is not a valid zip file.'));
        }

        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = str_replace('\\', '/', $stat['name']);

            if (str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name) || preg_match('#^[A-Za-z]:#', $name)) {
                $zip->close();
                throw new UpdateException(__('The update package contains an unsafe path: :path', ['path' => $name]));
            }

            $total += $stat['size'];
        }

        if ($total > self::MAX_UNPACKED_BYTES) {
            $zip->close();
            throw new UpdateException(__('The update package is unexpectedly large.'));
        }

        File::ensureDirectoryExists($staging);
        if (! $zip->extractTo($staging)) {
            $zip->close();
            throw new UpdateException(__('Could not extract the update package.'));
        }
        $zip->close();

        if (is_file($staging.'/artisan')) {
            return $staging;
        }

        $dirs = File::directories($staging);

        return count($dirs) === 1 && is_file($dirs[0].'/artisan') ? $dirs[0] : $staging;
    }

    private function assertValidPackage(string $root, ?string $expectedVersion): void
    {
        foreach (self::REQUIRED_FILES as $file) {
            if (! is_file($root.'/'.$file)) {
                throw new UpdateException(__('The update package is missing :file.', ['file' => $file]));
            }
        }

        if ($expectedVersion !== null && $this->packageVersion($root) !== $expectedVersion) {
            throw new UpdateException(__('The package version does not match release :version.', ['version' => $expectedVersion]));
        }
    }

    private function packageVersion(string $root): ?string
    {
        $config = (string) @file_get_contents($root.'/config/socialxtra.php');

        return preg_match("/'version'\s*=>\s*'([^']+)'/", $config, $m) ? $m[1] : null;
    }

    private function backup(): string
    {
        $dir = $this->workPath.'/backups';
        File::ensureDirectoryExists($dir);

        $path = $dir.'/backup-'.$this->currentVersion().'-'.now()->format('Ymd-His').'.zip';
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new UpdateException(__('Could not create the backup file.'));
        }

        foreach ($this->files($this->basePath) as $relative) {
            $zip->addFile($this->basePath.'/'.$relative, $relative);
        }

        if (! $zip->close()) {
            throw new UpdateException(__('Could not write the backup file.'));
        }

        // Keep only the newest backups.
        collect($this->backups())->slice(self::KEEP_BACKUPS)->each(fn ($b) => @unlink($dir.'/'.$b['name']));

        return $path;
    }

    /**
     * Copy package files over the installation. `vendor/` is swapped last
     * and as a whole, so stale dependency files can't linger.
     */
    private function apply(string $root): void
    {
        // A package without a manifest (e.g. an old backup) must not be
        // cleaned against the previous version's manifest.
        if (! is_file($root.'/'.self::MANIFEST)) {
            @unlink($this->basePath.'/'.self::MANIFEST);
        }

        foreach ($this->files($root) as $relative) {
            if (str_starts_with($relative, 'vendor/')) {
                continue;
            }

            $target = $this->basePath.'/'.$relative;
            File::ensureDirectoryExists(dirname($target));

            if (! @copy($root.'/'.$relative, $target)) {
                throw new UpdateException(__('Could not write :file. Check file permissions.', ['file' => $relative]));
            }
        }

        if (is_dir($root.'/vendor')) {
            $old = $this->basePath.'/vendor.old-'.now()->format('YmdHis');

            if (is_dir($this->basePath.'/vendor') && ! @rename($this->basePath.'/vendor', $old)) {
                throw new UpdateException(__('Could not replace the vendor folder. Check file permissions.'));
            }

            if (! @rename($root.'/vendor', $this->basePath.'/vendor')) {
                // Different filesystem: fall back to copying.
                if (! File::copyDirectory($root.'/vendor', $this->basePath.'/vendor')) {
                    @rename($old, $this->basePath.'/vendor');
                    throw new UpdateException(__('Could not install the new vendor folder.'));
                }
            }

            File::deleteDirectory($old);
        }
    }

    /**
     * Relative paths of all files under $root, excluding preserved paths and
     * leftover vendor.old-* folders.
     *
     * @return \Generator<string>
     */
    private function files(string $root): \Generator
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $relative = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($root))), '/');

            if ($this->isPreserved($relative)) {
                continue;
            }

            yield $relative;
        }
    }

    /**
     * Delete application files that are not in the installed package's
     * manifest (files removed between versions). Only touches MANAGED_DIRS;
     * does nothing when there is no manifest, e.g. on a development checkout.
     */
    public function removeStaleFiles(): int
    {
        $manifestPath = $this->basePath.'/'.self::MANIFEST;

        if (! is_file($manifestPath)) {
            return 0;
        }

        $keep = array_flip(array_filter(array_map('trim', file($manifestPath) ?: [])));

        if (count($keep) < count(self::REQUIRED_FILES)) {
            return 0; // Implausibly small manifest: do not trust it.
        }

        $removed = 0;
        foreach (self::MANAGED_DIRS as $dir) {
            if (! is_dir($this->basePath.'/'.$dir)) {
                continue;
            }

            foreach (iterator_to_array($this->files($this->basePath.'/'.$dir), false) as $relative) {
                $relative = $dir.'/'.$relative;

                if (! isset($keep[$relative]) && ! $this->isPreserved($relative) && @unlink($this->basePath.'/'.$relative)) {
                    $removed++;
                }
            }

            $this->removeEmptyDirectories($this->basePath.'/'.$dir);
        }

        return $removed;
    }

    private function removeEmptyDirectories(string $dir): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname()); // fails silently unless empty
            }
        }
    }

    public function isPreserved(string $relative): bool
    {
        if (preg_match('#^vendor\.old-#', $relative)) {
            return true;
        }

        foreach (self::PRESERVE as $path) {
            if ($relative === $path || str_starts_with($relative, $path.'/')) {
                return true;
            }
        }

        return false;
    }

    private function assertDiskSpace(int $assetSize): void
    {
        $free = @disk_free_space($this->basePath);
        $needed = max($assetSize, 20 * 1024 * 1024) * 8; // zip + unpacked + backup

        if ($free !== false && $free < $needed) {
            throw new UpdateException(__('Not enough disk space for the update (need about :mb MB).', ['mb' => (int) ceil($needed / 1048576)]));
        }
    }

    private function enterMaintenance(): void
    {
        if ($this->settings->get('updates.maintenance_was') === null) {
            $this->settings->set('updates.maintenance_was', $this->settings->bool('maintenance.enabled') ? '1' : '0');
        }

        $this->settings->set('maintenance.enabled', true);
    }

    private function leaveMaintenance(): void
    {
        $was = $this->settings->get('updates.maintenance_was');

        if ($was === null) {
            return; // the updater did not turn maintenance on
        }

        $this->settings->setMany([
            'maintenance.enabled' => $was === '1',
            'updates.maintenance_was' => null,
        ]);
    }

    private function notifyAdmins(string $title, string $body): void
    {
        try {
            User::where('is_super_admin', true)->each(
                fn (User $admin) => $admin->notify(new SystemNotification($title, $body, route('admin.updates.index')))
            );
        } catch (Throwable $e) {
            report($e);
        }
    }
}

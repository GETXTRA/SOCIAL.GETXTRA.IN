<?php

namespace App\Console\Commands;

use App\Support\Settings;
use App\Support\Updates\Updater;
use Illuminate\Console\Command;
use Throwable;

class UpdateCommand extends Command
{
    protected $signature = 'socialxtra:update
        {--check : Only check GitHub for a new release (installs it if auto-update is on)}
        {--finalize : Finish a pending update (migrations, caches)}';

    protected $description = 'Check for and install SocialXTRA updates from GitHub Releases';

    public function handle(Updater $updater, Settings $settings): int
    {
        if ($this->option('finalize')) {
            if (! $updater->pendingFinalize()) {
                return self::SUCCESS;
            }

            $version = $updater->finalize();
            $this->info("Finalized update to {$version}.");

            return self::SUCCESS;
        }

        try {
            $release = $updater->check();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $release || ! $updater->updateAvailable()) {
            $this->info('SocialXTRA '.$updater->currentVersion().' is up to date.');

            return self::SUCCESS;
        }

        $this->info("Version {$release->version} is available (current: {$updater->currentVersion()}).");

        if ($this->option('check') && ! $settings->bool('updates.auto_install')) {
            return self::SUCCESS;
        }

        try {
            $backup = $updater->install($release);
        } catch (Throwable $e) {
            $this->error('Update failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Files updated. Backup: '.basename($backup));
        $this->info('Database migrations will run on the next scheduler tick (or run: php artisan socialxtra:update --finalize).');

        return self::SUCCESS;
    }
}

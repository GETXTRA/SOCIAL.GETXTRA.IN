<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Installer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class SystemController extends Controller
{
    public function index(): View
    {
        $dbOk = true;
        $dbVersion = null;
        try {
            $dbVersion = DB::connection()->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION);
        } catch (Throwable) {
            $dbOk = false;
        }

        $cronLast = settings('system.cron_last_run');
        $cronAt = $cronLast ? Carbon::parse($cronLast) : null;

        return view('admin.system', [
            'requirements' => Installer::requirements(),
            'appInfo' => [
                'version' => config('socialxtra.version'),
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
                'env' => app()->environment(),
                'debug' => (bool) config('app.debug'),
                'timezone' => config('app.timezone'),
            ],
            'db' => ['ok' => $dbOk, 'driver' => DB::getDriverName(), 'version' => $dbVersion],
            'queue' => [
                'driver' => config('queue.default'),
                'pending' => $this->safeCount('jobs'),
                'failed' => $this->safeCount('failed_jobs'),
            ],
            'cron' => [
                'last' => $cronAt,
                'ok' => $cronAt !== null && $cronAt->gt(now()->subMinutes(5)),
                'command' => PHP_BINARY.' '.base_path('artisan').' schedule:run >> /dev/null 2>&1',
            ],
            'pendingMigrations' => $this->pendingMigrations(),
            'disk' => [
                'free' => @disk_free_space(base_path()) ?: null,
                'total' => @disk_total_space(base_path()) ?: null,
            ],
            'recentFailedJobs' => DB::table('failed_jobs')->latest('failed_at')->limit(10)->get(['uuid', 'queue', 'exception', 'failed_at']),
        ]);
    }

    public function migrate(): RedirectResponse
    {
        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['system' => __('Migration failed: :error', ['error' => $e->getMessage()])]);
        }

        Audit::log('admin.migrations_run', null, ['output' => trim(Artisan::output())], workspaceId: null);

        return back()->with('status', __('Database is up to date.'));
    }

    public function clearCache(): RedirectResponse
    {
        Artisan::call('optimize:clear');
        settings()->flush();
        Audit::log('admin.cache_cleared', null, workspaceId: null);

        return back()->with('status', __('Caches cleared.'));
    }

    public function retryFailedJobs(): RedirectResponse
    {
        Artisan::call('queue:retry', ['id' => ['all']]);
        Audit::log('admin.failed_jobs_retried', null, workspaceId: null);

        return back()->with('status', __('Failed jobs were pushed back onto the queue.'));
    }

    private function safeCount(string $table): ?int
    {
        try {
            return DB::table($table)->count();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<string>
     */
    private function pendingMigrations(): array
    {
        try {
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles([database_path('migrations')]);
            $ran = $migrator->getRepository()->getRan();

            return array_values(array_diff(array_keys($files), $ran));
        } catch (Throwable) {
            return [];
        }
    }
}

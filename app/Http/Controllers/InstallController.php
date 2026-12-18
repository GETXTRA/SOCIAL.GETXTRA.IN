<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\EnvWriter;
use App\Support\Installer;
use App\Support\Settings;
use Database\Seeders\PlanSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use PDO;
use Throwable;

/**
 * Three-step web installer: requirements → database → admin account.
 * Locked by the install.pending middleware once installed.
 */
class InstallController extends Controller
{
    public function welcome(): View
    {
        return view('install.welcome', ['requirements' => Installer::requirements()]);
    }

    public function database(): View|RedirectResponse
    {
        if (! Installer::requirements()['ok']) {
            return redirect()->route('install.welcome');
        }

        return view('install.database', [
            'defaults' => [
                'host' => config('database.connections.mysql.host'),
                'port' => config('database.connections.mysql.port'),
                'database' => config('database.connections.mysql.database'),
                'username' => config('database.connections.mysql.username'),
            ],
        ]);
    }

    public function saveDatabase(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'app_url' => ['required', 'url', 'max:255'],
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'username' => ['required', 'string', 'max:64'],
            'password' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            new PDO(
                "mysql:host={$data['host']};port={$data['port']};dbname={$data['database']}",
                $data['username'],
                $data['password'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
            );
        } catch (Throwable $e) {
            return back()->withInput($request->except('password'))
                ->withErrors(['host' => __('Could not connect to the database: :error', ['error' => $e->getMessage()])]);
        }

        try {
            (new EnvWriter(base_path('.env')))->set([
                'APP_URL' => rtrim($data['app_url'], '/'),
                'DB_CONNECTION' => 'mysql',
                'DB_HOST' => $data['host'],
                'DB_PORT' => (string) $data['port'],
                'DB_DATABASE' => $data['database'],
                'DB_USERNAME' => $data['username'],
                'DB_PASSWORD' => $data['password'] ?? '',
            ]);
        } catch (Throwable $e) {
            return back()->withInput($request->except('password'))->withErrors(['host' => $e->getMessage()]);
        }

        $this->useConnection($data);

        try {
            Artisan::call('migrate', ['--force' => true]);
            (new PlanSeeder)->run();
        } catch (Throwable $e) {
            report($e);

            return back()->withInput($request->except('password'))
                ->withErrors(['host' => __('Database migration failed: :error', ['error' => $e->getMessage()])]);
        }

        $request->session()->put('install.database_ready', true);

        return redirect()->route('install.admin');
    }

    public function admin(Request $request): View|RedirectResponse
    {
        if (! $request->session()->get('install.database_ready')) {
            return redirect()->route('install.database');
        }

        return view('install.admin');
    }

    public function saveAdmin(Request $request, Settings $settings): RedirectResponse
    {
        if (! $request->session()->get('install.database_ready')) {
            return redirect()->route('install.database');
        }

        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()->mixedCase()],
        ]);

        if (User::where('is_super_admin', true)->exists()) {
            // Database already has an admin (e.g. reinstall over an existing DB): just finish.
            return $this->finish($request);
        }

        DB::transaction(function () use ($data, $settings) {
            $admin = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
            ]);
            $admin->forceFill(['is_super_admin' => true, 'email_verified_at' => now()])->save();

            $settings->setMany([
                'brand.name' => $data['site_name'],
                'auth.registration_enabled' => true,
                'auth.require_email_verification' => false,
            ]);
        });

        return $this->finish($request);
    }

    private function finish(Request $request): RedirectResponse
    {
        file_put_contents(Installer::markerPath(), now()->toIso8601String());

        if (! app()->runningUnitTests()) {
            try {
                (new EnvWriter(base_path('.env')))->set(['APP_INSTALLED' => true]);
            } catch (Throwable) {
                // storage/installed is enough on its own.
            }
        }

        $request->session()->forget('install.database_ready');

        return redirect()->route('login')->with('status', __('Installation complete. Sign in with your admin account.'));
    }

    private function useConnection(array $data): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $data['host'],
            'database.connections.mysql.port' => $data['port'],
            'database.connections.mysql.database' => $data['database'],
            'database.connections.mysql.username' => $data['username'],
            'database.connections.mysql.password' => $data['password'] ?? '',
        ]);

        DB::purge('mysql');
        DB::setDefaultConnection('mysql');
    }
}

<?php

namespace App\Providers;

use App\Models\User;
use App\Support\CurrentWorkspace;
use App\Support\Installer;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentWorkspace::class);
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $this->applyPlatformSettings();
        $this->registerGates();
        $this->registerRateLimiters();

        View::composer('*', function ($view) {
            $view->with('brand', brand());
        });
    }

    /**
     * Overlay admin-managed settings (branding, SMTP) on top of config files.
     */
    private function applyPlatformSettings(): void
    {
        if (! Installer::isInstalled()) {
            return;
        }

        try {
            $settings = $this->app->make(Settings::class);

            if ($name = $settings->get('brand.name')) {
                config(['app.name' => $name]);
            }

            if ($settings->get('mail.mailer') === 'smtp' && $settings->get('mail.host')) {
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $settings->get('mail.host'),
                    'mail.mailers.smtp.port' => (int) $settings->get('mail.port', 587),
                    'mail.mailers.smtp.username' => $settings->get('mail.username'),
                    'mail.mailers.smtp.password' => $settings->get('mail.password'),
                    'mail.mailers.smtp.scheme' => $settings->get('mail.scheme') ?: null,
                ]);
            }

            if ($from = $settings->get('mail.from_address')) {
                config(['mail.from.address' => $from, 'mail.from.name' => $settings->get('mail.from_name', config('app.name'))]);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function registerGates(): void
    {
        foreach (config('socialxtra.permissions') as $permission) {
            Gate::define($permission, function (User $user) use ($permission) {
                $workspace = app(CurrentWorkspace::class)->get();

                return $workspace !== null && $user->hasWorkspacePermission($workspace, $permission);
            });
        }

        Gate::define('super-admin', fn (User $user) => $user->is_super_admin);
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id').'|'.$request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));

        RateLimiter::for('forms', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
    }
}

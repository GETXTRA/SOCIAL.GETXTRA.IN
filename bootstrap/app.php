<?php

use App\Http\Middleware\CheckMaintenanceMode;
use App\Http\Middleware\EnsureEmailVerifiedIfRequired;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\EnsureNotSuspended;
use App\Http\Middleware\EnsureOnboarded;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\RedirectIfInstalled;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCurrentWorkspace;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            EnsureInstalled::class,
            SetLocale::class,
            EnsureNotSuspended::class,
            CheckMaintenanceMode::class,
        ]);

        $middleware->alias([
            'install.pending' => RedirectIfInstalled::class,
            'super.admin' => EnsureSuperAdmin::class,
            'workspace' => SetCurrentWorkspace::class,
            'onboarded' => EnsureOnboarded::class,
            'verified.optional' => EnsureEmailVerifiedIfRequired::class,
        ]);

        // Resolve the tenant before route-model binding so workspace scopes apply to bound models.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: SetCurrentWorkspace::class,
        );

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

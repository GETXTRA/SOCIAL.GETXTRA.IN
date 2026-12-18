<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MetaDataDeletionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\Settings;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web installer (locked with a 404 once installed)
|--------------------------------------------------------------------------
*/
Route::prefix('install')->name('install.')->middleware('install.pending')->controller(InstallController::class)->group(function () {
    Route::get('/', 'welcome')->name('welcome');
    Route::get('database', 'database')->name('database');
    Route::post('database', 'saveDatabase')->name('database.save');
    Route::get('admin', 'admin')->name('admin');
    Route::post('admin', 'saveAdmin')->name('admin.save');
});

// Private tool: no public website. The root goes straight to the app.
Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

/*
| Public pages that the Meta app settings require. Not indexed by search engines.
*/
Route::controller(LegalController::class)->group(function () {
    Route::get('privacy-policy', 'privacy')->name('legal.privacy');
    Route::get('terms', 'terms')->name('legal.terms');
    Route::get('data-deletion', 'dataDeletion')->name('legal.data-deletion');
    Route::post('data-deletion', 'submitDataDeletion')->middleware('throttle:forms')->name('legal.data-deletion.submit');
    Route::get('data-deletion/status/{code}', 'dataDeletionStatus')->name('legal.data-deletion.status');
});

Route::post('locale', LocaleController::class)->name('locale');

// Meta "Data Deletion Request Callback" URL (configure in the Meta App dashboard).
Route::post('meta/data-deletion', MetaDataDeletionController::class)
    ->middleware('throttle:webhooks')
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->name('meta.data-deletion');

/*
|--------------------------------------------------------------------------
| Authentication (no public sign-up)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [Auth\LoginController::class, 'show'])->name('login');
    Route::post('login', [Auth\LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'show'])->name('two-factor.login');
    Route::post('two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor');
});

Route::middleware(['auth', 'workspace'])->group(function () {
    Route::post('logout', [Auth\LoginController::class, 'destroy'])->name('logout');

    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    /*
    | System administration (the installer's admin account).
    */
    Route::prefix('admin')->name('admin.')->middleware('super.admin')->group(function () {
        Route::redirect('/', '/admin/system')->name('dashboard');

        Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');

        Route::get('system', [Admin\SystemController::class, 'index'])->name('system');
        Route::post('system/migrate', [Admin\SystemController::class, 'migrate'])->name('system.migrate');
        Route::post('system/cache', [Admin\SystemController::class, 'clearCache'])->name('system.cache');
        Route::post('system/failed-jobs/retry', [Admin\SystemController::class, 'retryFailedJobs'])->name('system.retry');

        Route::prefix('updates')->name('updates.')->controller(Admin\UpdateController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('check', 'check')->middleware('throttle:10,1')->name('check');
            Route::post('install', 'install')->middleware('throttle:3,10')->name('install');
            Route::post('finalize', 'finalize')->name('finalize');
            Route::put('settings', 'settings')->name('settings');
            Route::post('restore', 'restore')->middleware('throttle:3,10')->name('restore');
            Route::get('backups/{backup}', 'download')->name('backup');
        });

        Route::get('audit-logs', [Admin\AuditLogController::class, 'index'])->name('audit');
        Route::get('data-deletion', [Admin\DataDeletionController::class, 'index'])->name('deletions');
        Route::put('data-deletion/{deletion}', [Admin\DataDeletionController::class, 'update'])->name('deletions.complete');
    });

    Route::middleware('onboarded')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::post('tour/complete', [DashboardController::class, 'completeTour'])->name('tour.complete');

        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('profile', [Settings\ProfileController::class, 'edit'])->name('profile');
            Route::put('profile', [Settings\ProfileController::class, 'update'])->name('profile.update');
            Route::put('password', [Settings\ProfileController::class, 'password'])->name('password.update');

            Route::get('security', [Settings\SecurityController::class, 'show'])->name('security');
            Route::post('two-factor', [Settings\SecurityController::class, 'enable'])->name('two-factor.enable');
            Route::post('two-factor/confirm', [Settings\SecurityController::class, 'confirm'])->name('two-factor.confirm');
            Route::post('two-factor/recovery-codes', [Settings\SecurityController::class, 'regenerateCodes'])->name('two-factor.codes');
            Route::delete('two-factor', [Settings\SecurityController::class, 'disable'])->name('two-factor.disable');

            Route::get('workspace', [Settings\WorkspaceSettingsController::class, 'edit'])->name('workspace');
            Route::put('workspace', [Settings\WorkspaceSettingsController::class, 'update'])->middleware('can:workspace.update')->name('workspace.update');
        });

    });
});

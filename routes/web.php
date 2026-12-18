<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MetaDataDeletionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\Settings;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\WorkspaceController;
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

/*
|--------------------------------------------------------------------------
| Public marketing website
|--------------------------------------------------------------------------
*/
Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('features', 'features')->name('features');
    Route::get('instagram-automation', 'instagram')->name('instagram');
    Route::get('facebook-automation', 'facebook')->name('facebook');
    Route::get('ai-content-studio', 'aiStudio')->name('ai-studio');
    Route::get('pricing', 'pricing')->name('pricing');
    Route::get('live-demo', 'demo')->name('demo');
    Route::get('integrations', 'integrations')->name('integrations');
    Route::get('blog', 'blog')->name('blog.index');
    Route::get('blog/{post:slug}', 'blogPost')->name('blog.show');
    Route::get('help', 'help')->name('help');
    Route::get('contact', 'contact')->name('contact');
    Route::post('contact', 'submitContact')->middleware('throttle:forms')->name('contact.submit');
    Route::get('privacy-policy', 'privacy')->name('legal.privacy');
    Route::get('terms', 'terms')->name('legal.terms');
    Route::get('refund-policy', 'refund')->name('legal.refund');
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
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [Auth\LoginController::class, 'show'])->name('login');
    Route::post('login', [Auth\LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('register', [Auth\RegisterController::class, 'show'])->name('register');
    Route::post('register', [Auth\RegisterController::class, 'store'])->middleware('throttle:register');
    Route::get('two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'show'])->name('two-factor.login');
    Route::post('two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor');
    Route::get('forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:forms')->name('password.email');
    Route::get('reset-password/{token}', [Auth\PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('reset-password', [Auth\PasswordResetController::class, 'update'])->name('password.update');
});

Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');

Route::middleware('auth')->group(function () {
    Route::post('logout', [Auth\LoginController::class, 'destroy'])->name('logout');

    Route::get('email/verify', [Auth\EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [Auth\EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [Auth\EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');

    Route::post('invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');

    Route::get('workspaces/create', [WorkspaceController::class, 'create'])->name('workspaces.create');
    Route::post('workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');

    /*
    | Tenant area: everything below runs inside the user's current workspace.
    */
    Route::middleware(['verified.optional', 'workspace'])->group(function () {
        Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
        Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

        Route::middleware('onboarded')->group(function () {
            Route::get('dashboard', DashboardController::class)->name('dashboard');
            Route::post('tour/complete', [DashboardController::class, 'completeTour'])->name('tour.complete');
            Route::post('workspaces/{workspace}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');

            Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::post('notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');

            Route::prefix('settings')->name('settings.')->group(function () {
                Route::get('profile', [Settings\ProfileController::class, 'edit'])->name('profile');
                Route::put('profile', [Settings\ProfileController::class, 'update'])->name('profile.update');
                Route::put('password', [Settings\ProfileController::class, 'password'])->name('password.update');
                Route::delete('account', [Settings\ProfileController::class, 'destroy'])->name('account.destroy');

                Route::get('security', [Settings\SecurityController::class, 'show'])->name('security');
                Route::post('two-factor', [Settings\SecurityController::class, 'enable'])->name('two-factor.enable');
                Route::post('two-factor/confirm', [Settings\SecurityController::class, 'confirm'])->name('two-factor.confirm');
                Route::post('two-factor/recovery-codes', [Settings\SecurityController::class, 'regenerateCodes'])->name('two-factor.codes');
                Route::delete('two-factor', [Settings\SecurityController::class, 'disable'])->name('two-factor.disable');

                Route::get('workspace', [Settings\WorkspaceSettingsController::class, 'edit'])->name('workspace');
                Route::put('workspace', [Settings\WorkspaceSettingsController::class, 'update'])->middleware('can:workspace.update')->name('workspace.update');
                Route::delete('workspace', [Settings\WorkspaceSettingsController::class, 'destroy'])->middleware('can:workspace.delete')->name('workspace.destroy');

                Route::middleware('can:team.manage')->group(function () {
                    Route::get('team', [Settings\TeamController::class, 'index'])->name('team');
                    Route::post('team/invitations', [Settings\TeamController::class, 'invite'])->name('team.invite');
                    Route::delete('team/invitations/{invitation}', [Settings\TeamController::class, 'cancelInvite'])->name('team.invite.cancel');
                    Route::put('team/members/{user}', [Settings\TeamController::class, 'updateRole'])->name('team.role');
                    Route::delete('team/members/{user}', [Settings\TeamController::class, 'remove'])->name('team.remove');
                });

                Route::get('audit-log', [Settings\AuditLogController::class, 'index'])->middleware('can:team.manage')->name('audit');
            });
        });
    });

    /*
    |----------------------------------------------------------------------
    | Super Admin panel
    |----------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->middleware('super.admin')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        Route::put('users/{user}/status', [Admin\UserController::class, 'updateStatus'])->name('users.status');

        Route::get('workspaces', [Admin\WorkspaceController::class, 'index'])->name('workspaces.index');
        Route::put('workspaces/{workspace}', [Admin\WorkspaceController::class, 'update'])->name('workspaces.update');

        Route::resource('plans', Admin\PlanController::class)->except('show');
        Route::resource('blog', Admin\BlogController::class)->except('show')->parameters(['blog' => 'post']);

        Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::post('settings/test-mail', [Admin\SettingsController::class, 'testMail'])->middleware('throttle:forms')->name('settings.test-mail');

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
        Route::get('messages', [Admin\InboxController::class, 'messages'])->name('messages');
        Route::get('data-deletion', [Admin\InboxController::class, 'deletions'])->name('deletions');
        Route::put('data-deletion/{deletion}', [Admin\InboxController::class, 'completeDeletion'])->name('deletions.complete');
    });
});

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\Audit;
use App\Support\Settings;
use App\Support\Updates\Updater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

class UpdateController extends Controller
{
    public function index(Updater $updater, Settings $settings): View
    {
        $latest = $updater->latest();

        return view('admin.updates', [
            'current' => $updater->currentVersion(),
            'latest' => $latest,
            'available' => $updater->updateAvailable(),
            'notes' => $latest ? Str::markdown($latest->notes, ['html_input' => 'strip', 'allow_unsafe_links' => false]) : null,
            'checkedAt' => $settings->get('updates.checked_at'),
            'pending' => $updater->pendingFinalize(),
            'lastError' => $settings->get('updates.last_error'),
            'repository' => $updater->repository(),
            'autoInstall' => $settings->bool('updates.auto_install'),
            'hasToken' => filled($settings->get('updates.github_token')),
            'backups' => $updater->backups(),
            'zipAvailable' => class_exists(ZipArchive::class),
            'history' => AuditLog::with('user:id,name')->where('action', 'like', 'system.update%')->latest('created_at')->limit(15)->get(),
        ]);
    }

    public function check(Updater $updater): RedirectResponse
    {
        try {
            $release = $updater->check();
        } catch (Throwable $e) {
            return back()->withErrors(['update' => $e->getMessage()]);
        }

        if (! $release) {
            return back()->with('status', __('No releases with an update package were found in :repo.', ['repo' => $updater->repository()]));
        }

        return back()->with('status', $updater->updateAvailable()
            ? __('Version :version is available.', ['version' => $release->version])
            : __('You are on the latest version.'));
    }

    public function install(Request $request, Updater $updater): RedirectResponse
    {
        $latest = $updater->latest();

        if (! $latest || ! $updater->updateAvailable()) {
            return back()->withErrors(['update' => __('There is no newer version to install. Check for updates first.')]);
        }

        $request->validate(['confirm_version' => ['required', Rule::in([$latest->version])]]);

        try {
            $updater->install($latest, $request->user()->id);
        } catch (Throwable $e) {
            return back()->withErrors(['update' => __('Update failed: :error', ['error' => $e->getMessage()])]);
        }

        // Finalize runs in the next request so it loads the new code.
        return redirect()->route('admin.updates.index');
    }

    public function finalize(Request $request, Updater $updater): RedirectResponse
    {
        if (! $updater->pendingFinalize()) {
            return redirect()->route('admin.updates.index');
        }

        try {
            $version = $updater->finalize($request->user()->id);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('admin.updates.index')->withErrors(['update' => __('Finishing the update failed: :error', ['error' => $e->getMessage()])]);
        }

        return redirect()->route('admin.updates.index')->with('status', __('SocialXTRA was updated to :version.', ['version' => $version]));
    }

    public function settings(Request $request, Settings $settings): RedirectResponse
    {
        $data = $request->validate([
            'repository' => ['required', 'string', 'max:140', 'regex:#^[A-Za-z0-9_.\-]+/[A-Za-z0-9_.\-]+$#'],
            'github_token' => ['nullable', 'string', 'max:255'],
        ]);

        $settings->setMany([
            'updates.repository' => $data['repository'],
            'updates.auto_install' => $request->boolean('auto_install'),
        ]);

        if ($request->boolean('remove_token')) {
            $settings->set('updates.github_token', null);
        } elseif (filled($data['github_token'] ?? null)) {
            $settings->set('updates.github_token', $data['github_token'], encrypted: true);
        }

        Audit::log('admin.update_settings_changed', null, ['repository' => $data['repository'], 'auto_install' => $request->boolean('auto_install')], workspaceId: null);

        return back()->with('status', __('Update settings saved.'));
    }

    public function restore(Request $request, Updater $updater): RedirectResponse
    {
        $data = $request->validate(['backup' => ['required', 'string', 'max:100']]);

        try {
            $updater->restore($data['backup'], $request->user()->id);
        } catch (Throwable $e) {
            return back()->withErrors(['update' => __('Restore failed: :error', ['error' => $e->getMessage()])]);
        }

        return redirect()->route('admin.updates.index');
    }

    public function download(Updater $updater, string $backup): BinaryFileResponse
    {
        try {
            $path = $updater->backupPath($backup);
        } catch (Throwable) {
            abort(404);
        }

        return response()->download($path);
    }
}

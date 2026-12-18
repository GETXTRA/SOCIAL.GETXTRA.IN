<x-layouts.app :title="__('Updates')">
    <x-page-header :title="__('Software updates')" :subtitle="__('Installed from GitHub Releases of :repo', ['repo' => $repository])">
        <form method="POST" action="{{ route('admin.updates.check') }}">
            @csrf
            <button class="btn btn-secondary"><x-icon name="arrow-path" class="size-4" /> {{ __('Check now') }}</button>
        </form>
    </x-page-header>

    @if ($pending)
        {{-- Stage 2 runs in a new request so the freshly copied code is loaded. --}}
        <form method="POST" action="{{ route('admin.updates.finalize') }}" x-data x-init="setTimeout(() => $el.submit(), 800)" class="card mb-6 flex items-center gap-4 border-brand-300 p-6">
            @csrf
            <svg class="size-6 animate-spin text-brand-600" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3"/></svg>
            <div class="flex-1">
                <p class="font-semibold">{{ __('Finishing update to :version…', ['version' => $pending]) }}</p>
                <p class="text-sm text-slate-500">{{ __('Running database migrations and clearing caches. The site is in maintenance mode until this completes.') }}</p>
            </div>
            <button class="btn btn-primary">{{ __('Finish now') }}</button>
        </form>
    @endif

    @if (! $zipAvailable)
        <div class="card mb-6 border-rose-200 p-4 text-sm text-rose-700">{{ __('The PHP zip extension is not enabled. Enable it in cPanel → Select PHP Version to use updates.') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm text-slate-500">{{ __('Installed version') }}</p>
                    <p class="text-3xl font-bold">v{{ $current }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-slate-500">{{ __('Latest release') }}</p>
                    <p class="text-3xl font-bold {{ $available ? 'gradient-text' : '' }}">{{ $latest ? 'v'.$latest->version : '—' }}</p>
                    <p class="text-xs text-slate-500">{{ $checkedAt ? __('Checked :time', ['time' => \Illuminate\Support\Carbon::parse($checkedAt)->diffForHumans()]) : __('Never checked') }}</p>
                </div>
            </div>

            @if ($lastError && ! $pending)
                <p class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">{{ __('Last update attempt failed:') }} {{ $lastError }}</p>
            @endif

            @if ($available)
                <div class="mt-6 border-t border-slate-200 pt-6 dark:border-slate-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-semibold">{{ $latest->name }}</h2>
                        <a href="{{ $latest->htmlUrl }}" target="_blank" rel="noopener" class="text-sm text-brand-600 hover:underline">{{ __('View on GitHub') }}</a>
                    </div>
                    @if ($latest->publishedAt)
                        <p class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($latest->publishedAt)->translatedFormat('d M Y') }} · {{ number_format($latest->assetSize / 1048576, 1) }} MB</p>
                    @endif
                    @if (trim(strip_tags($notes)))
                        <div class="prose-content mt-4 max-h-80 overflow-y-auto text-sm">{!! $notes !!}</div>
                    @endif

                    <form method="POST" action="{{ route('admin.updates.install') }}" class="mt-6 space-y-4 rounded-xl bg-slate-50 p-4 dark:bg-slate-800/50"
                          x-data="{ busy: false }" @submit="busy = true">
                        @csrf
                        <ul class="list-disc space-y-1 pl-5 text-sm text-slate-600 dark:text-slate-400">
                            <li>{{ __('The site goes into maintenance mode while updating (you keep access).') }}</li>
                            <li>{{ __('A backup of the current code is saved first. .env and storage/ are never touched.') }}</li>
                            <li>{{ __('Back up your database in cPanel → phpMyAdmin before major updates.') }}</li>
                        </ul>
                        <div class="flex flex-wrap items-end gap-3">
                            <x-field name="confirm_version" :label="__('Type :version to confirm', ['version' => $latest->version])" required autocomplete="off" class="w-56" />
                            <button class="btn btn-primary" :disabled="busy" @disabled($pending || ! $zipAvailable)>
                                <span x-show="!busy">{{ __('Install update') }}</span>
                                <span x-cloak x-show="busy">{{ __('Installing… do not close this page') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            @elseif ($latest)
                <p class="mt-6 flex items-center gap-2 text-sm text-emerald-600"><x-icon name="check-circle" class="size-5" /> {{ __('You are on the latest version.') }}</p>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.updates.settings') }}" class="card space-y-4 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold">{{ __('Update settings') }}</h2>
            <x-field name="repository" :label="__('GitHub repository')" :value="$repository" required :help="__('owner/name. Releases must include socialxtra-cpanel.zip and its .sha256 file.')" />
            <x-field name="github_token" type="password" :label="__('Access token (private repos only)')" autocomplete="new-password" :placeholder="$hasToken ? '••••••••' : ''" :help="__('Fine-grained token with read-only Contents access. Stored encrypted.')" />
            @if ($hasToken)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_token" value="1" class="rounded border-slate-300 text-brand-600"> {{ __('Remove saved token') }}</label>
            @endif
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="auto_install" value="1" class="mt-0.5 rounded border-slate-300 text-brand-600" @checked($autoInstall)>
                <span>{{ __('Install new releases automatically') }}<span class="block text-xs text-slate-500">{{ __('Checked daily at 03:30 by the cron job. Off = check and notify only.') }}</span></span>
            </label>
            <button class="btn btn-primary w-full">{{ __('Save') }}</button>
        </form>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card overflow-x-auto">
            <h2 class="p-6 pb-2 font-semibold">{{ __('Code backups') }}</h2>
            <table class="table">
                <tbody>
                @forelse ($backups as $b)
                    <tr>
                        <td class="font-mono text-xs">{{ $b['name'] }}</td>
                        <td class="text-xs text-slate-500">{{ number_format($b['size'] / 1048576, 1) }} MB · {{ \Illuminate\Support\Carbon::createFromTimestamp($b['time'])->diffForHumans() }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.updates.backup', $b['name']) }}" class="text-sm text-brand-600 hover:underline">{{ __('Download') }}</a>
                            <form method="POST" action="{{ route('admin.updates.restore') }}" class="ml-3 inline" onsubmit="return confirm(@js(__('Restore the code from this backup? Database changes are not reverted.')))">
                                @csrf
                                <input type="hidden" name="backup" value="{{ $b['name'] }}">
                                <button class="text-sm text-rose-600 hover:underline">{{ __('Restore') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="py-6 text-center text-sm text-slate-500">{{ __('Backups appear here after the first update.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="card overflow-x-auto">
            <h2 class="p-6 pb-2 font-semibold">{{ __('Update history') }}</h2>
            <table class="table">
                <tbody>
                @forelse ($history as $log)
                    <tr>
                        <td class="text-xs whitespace-nowrap text-slate-500">{{ $log->created_at->diffForHumans() }}</td>
                        <td><code class="text-xs">{{ str_replace('system.update_', '', $log->action) }}</code></td>
                        <td class="max-w-xs truncate text-xs text-slate-500" title="{{ json_encode($log->meta) }}">{{ $log->meta['to'] ?? $log->meta['version'] ?? $log->meta['backup'] ?? '' }} {{ $log->meta['error'] ?? '' }}</td>
                    </tr>
                @empty
                    <tr><td class="py-6 text-center text-sm text-slate-500">{{ __('No updates yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>

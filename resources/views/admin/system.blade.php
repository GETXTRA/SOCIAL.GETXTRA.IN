<x-layouts.app :title="__('System health')">
    <x-page-header :title="__('System health')">
        <form method="POST" action="{{ route('admin.system.cache') }}">@csrf <button class="btn btn-secondary">{{ __('Clear caches') }}</button></form>
    </x-page-header>

    @php
        $checks = [
            [__('Database'), $db['ok'], $db['ok'] ? $db['driver'].' '.$db['version'] : __('Not connected')],
            [__('Cron (scheduler)'), $cron['ok'], $cron['last'] ? __('Last run :time', ['time' => $cron['last']->diffForHumans()]) : __('Never run')],
            [__('Queue'), ($queue['failed'] ?? 0) === 0, __(':pending pending, :failed failed (:driver)', ['pending' => $queue['pending'] ?? '?', 'failed' => $queue['failed'] ?? '?', 'driver' => $queue['driver']])],
            [__('Server requirements'), $requirements['ok'], $requirements['ok'] ? __('All met') : __('Some missing')],
            [__('Migrations'), count($pendingMigrations) === 0, count($pendingMigrations) === 0 ? __('Up to date') : trans_choice('{1} :count pending|[2,*] :count pending', count($pendingMigrations), ['count' => count($pendingMigrations)])],
            [__('Debug mode'), ! $appInfo['debug'] || $appInfo['env'] !== 'production', $appInfo['debug'] ? __('On (turn off in production)') : __('Off')],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($checks as [$label, $ok, $detail])
            <div class="card flex items-start gap-3 p-5">
                <span @class(['mt-0.5 rounded-full p-1', 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10' => $ok, 'bg-rose-100 text-rose-600 dark:bg-rose-500/10' => ! $ok])>
                    <x-icon :name="$ok ? 'check' : 'exclamation'" class="size-4" />
                </span>
                <div>
                    <p class="font-medium">{{ $label }}</p>
                    <p class="text-sm text-slate-500">{{ $detail }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card p-6">
            <h2 class="font-semibold">{{ __('Application') }}</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">{{ $brand['name'] }}</dt><dd>v{{ $appInfo['version'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Laravel</dt><dd>{{ $appInfo['laravel'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">PHP</dt><dd>{{ $appInfo['php'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Environment') }}</dt><dd>{{ $appInfo['env'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Time zone') }}</dt><dd>{{ $appInfo['timezone'] }}</dd></div>
                @if ($disk['total'])
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('Disk free') }}</dt><dd>{{ number_format($disk['free'] / 1073741824, 1) }} / {{ number_format($disk['total'] / 1073741824, 1) }} GB</dd></div>
                @endif
            </dl>
        </div>

        <div class="card p-6">
            <h2 class="font-semibold">{{ __('Cron job') }}</h2>
            <p class="mt-2 text-sm text-slate-500">{{ __('Add this in cPanel → Cron Jobs to run every minute. It runs scheduled tasks and processes the queue.') }}</p>
            <div x-data="copy(@js('* * * * * '.$cron['command']))" class="mt-3">
                <code class="block rounded-lg bg-slate-100 p-3 text-xs break-all dark:bg-slate-800">* * * * * {{ $cron['command'] }}</code>
                <button type="button" @click="copy()" class="btn btn-secondary mt-2 !py-1.5 text-xs" x-text="copied ? @js(__('Copied')) : @js(__('Copy'))"></button>
            </div>
        </div>
    </div>

    @if (count($pendingMigrations) > 0)
        <div class="card mt-6 p-6">
            <h2 class="font-semibold">{{ __('Pending database migrations') }}</h2>
            <ul class="mt-3 space-y-1 font-mono text-xs text-slate-500">
                @foreach ($pendingMigrations as $m) <li>{{ $m }}</li> @endforeach
            </ul>
            <form method="POST" action="{{ route('admin.system.migrate') }}" class="mt-4" onsubmit="return confirm(@js(__('Back up your database before running migrations. Continue?')))">
                @csrf
                <button class="btn btn-primary">{{ __('Run migrations') }}</button>
            </form>
        </div>
    @endif

    <div class="card mt-6 overflow-x-auto">
        <div class="flex items-center justify-between p-6 pb-2">
            <h2 class="font-semibold">{{ __('Recent failed jobs') }}</h2>
            @if ($recentFailedJobs->isNotEmpty())
                <form method="POST" action="{{ route('admin.system.retry') }}">@csrf <button class="btn btn-secondary !py-1.5 text-xs">{{ __('Retry all') }}</button></form>
            @endif
        </div>
        <table class="table">
            <tbody>
            @forelse ($recentFailedJobs as $job)
                <tr>
                    <td class="text-xs whitespace-nowrap text-slate-500">{{ \Illuminate\Support\Carbon::parse($job->failed_at)->diffForHumans() }}</td>
                    <td class="text-xs">{{ $job->queue }}</td>
                    <td class="max-w-xl truncate font-mono text-xs text-rose-600" title="{{ \Illuminate\Support\Str::limit($job->exception, 1000) }}">{{ \Illuminate\Support\Str::before($job->exception, "\n") }}</td>
                </tr>
            @empty
                <tr><td class="py-6 text-center text-sm text-slate-500">{{ __('No failed jobs.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>

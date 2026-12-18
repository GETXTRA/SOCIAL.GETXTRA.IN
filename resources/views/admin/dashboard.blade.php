<x-layouts.app :title="__('Super Admin')">
    <x-page-header :title="__('Platform overview')" :subtitle="$brand['name'].' · v'.config('socialxtra.version')" />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat :label="__('Users')" :value="number_format($stats['users'])" icon="users" />
        <x-stat :label="__('Workspaces')" :value="number_format($stats['workspaces'])" icon="building" />
        <x-stat :label="__('Active trials')" :value="number_format($stats['trialing'])" icon="clock" />
        <x-stat :label="__('Paying workspaces')" :value="number_format($stats['paying'])" icon="credit-card" :hint="__('Revenue analytics arrive with billing (Phase 5)')" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <h2 class="font-semibold">{{ __('Sign-ups, last 30 days') }}</h2>
            <div class="mt-6 flex h-48 items-end gap-1" role="img" aria-label="{{ __('Daily sign-ups chart') }}">
                @foreach ($series as $point)
                    <div class="group relative flex-1">
                        <div class="rounded-t bg-linear-to-t from-brand-600 to-accent-500 transition group-hover:opacity-80" style="height: {{ max(2, round($point['count'] / $maxSignups * 180)) }}px"></div>
                        <span class="pointer-events-none absolute -top-8 left-1/2 hidden -translate-x-1/2 rounded bg-slate-900 px-2 py-1 text-xs whitespace-nowrap text-white group-hover:block">{{ $point['date'] }}: {{ $point['count'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex justify-between text-xs text-slate-400"><span>{{ $series->first()['date'] }}</span><span>{{ $series->last()['date'] }}</span></div>
        </div>

        <div class="card p-6">
            <h2 class="font-semibold">{{ __('Needs attention') }}</h2>
            <ul class="mt-4 space-y-3 text-sm">
                <li class="flex justify-between"><a href="{{ route('admin.messages') }}" class="hover:underline">{{ __('New contact messages') }}</a> <span class="font-semibold">{{ $stats['new_messages'] }}</span></li>
                <li class="flex justify-between"><a href="{{ route('admin.deletions') }}" class="hover:underline">{{ __('Pending data deletion requests') }}</a> <span @class(['font-semibold', 'text-rose-600' => $stats['pending_deletions'] > 0])>{{ $stats['pending_deletions'] }}</span></li>
                <li class="flex justify-between"><a href="{{ route('admin.system') }}" class="hover:underline">{{ __('Failed queue jobs') }}</a> <span @class(['font-semibold', 'text-rose-600' => $stats['failed_jobs'] > 0])>{{ $stats['failed_jobs'] }}</span></li>
            </ul>
        </div>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <h2 class="p-6 pb-2 font-semibold">{{ __('Newest users') }}</h2>
        <table class="table">
            <tbody>
            @foreach ($recentUsers as $u)
                <tr>
                    <td><a href="{{ route('admin.users.show', $u) }}" class="font-medium hover:underline">{{ $u->name }}</a><br><span class="text-xs text-slate-500">{{ $u->email }}</span></td>
                    <td><x-status-badge :status="$u->status" /></td>
                    <td class="text-right text-xs text-slate-500">{{ $u->created_at->diffForHumans() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>

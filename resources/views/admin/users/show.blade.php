<x-layouts.app :title="$user->name">
    <x-page-header :title="$user->name" :subtitle="$user->email">
        @unless ($user->is_super_admin || $user->is(auth()->user()))
            <form method="POST" action="{{ route('admin.users.status', $user) }}">
                @csrf @method('PUT')
                @if ($user->isSuspended())
                    <input type="hidden" name="status" value="active">
                    <button class="btn btn-secondary">{{ __('Reactivate') }}</button>
                @else
                    <input type="hidden" name="status" value="suspended">
                    <button class="btn btn-danger" onclick="return confirm(@js(__('Suspend this user? They will be signed out.')))">{{ __('Suspend') }}</button>
                @endif
            </form>
        @endunless
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Status') }}</dt><dd><x-status-badge :status="$user->status" /></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Email verified') }}</dt><dd>{{ $user->email_verified_at?->format('d M Y') ?? __('No') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Two-factor') }}</dt><dd>{{ $user->hasTwoFactorEnabled() ? __('On') : __('Off') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Language') }}</dt><dd>{{ config('socialxtra.locales.'.$user->locale) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Last sign-in') }}</dt><dd>{{ $user->last_login_at?->diffForHumans() ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Last IP') }}</dt><dd>{{ $user->last_login_ip ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Joined') }}</dt><dd>{{ $user->created_at->format('d M Y') }}</dd></div>
            </dl>
        </div>
        <div class="card overflow-x-auto lg:col-span-2">
            <h2 class="p-6 pb-2 font-semibold">{{ __('Workspaces') }}</h2>
            <table class="table">
                <tbody>
                @forelse ($user->workspaces as $ws)
                    <tr>
                        <td class="font-medium">{{ $ws->name }}</td>
                        <td>{{ __(ucfirst($ws->pivot->role)) }}</td>
                        <td>{{ $ws->plan?->name ?? '—' }}</td>
                        <td><x-status-badge :status="$ws->subscription_status" /></td>
                    </tr>
                @empty
                    <tr><td class="py-6 text-center text-sm text-slate-500">{{ __('No workspaces.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <h2 class="p-6 pb-2 font-semibold">{{ __('Recent activity') }}</h2>
        <table class="table">
            <tbody>
            @forelse ($logs as $log)
                <tr><td class="text-xs text-slate-500">{{ $log->created_at->diffForHumans() }}</td><td><code class="text-xs">{{ $log->action }}</code></td><td class="text-xs text-slate-500">{{ $log->ip_address }}</td></tr>
            @empty
                <tr><td class="py-6 text-center text-sm text-slate-500">{{ __('No activity yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>

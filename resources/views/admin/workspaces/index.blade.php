<x-layouts.app :title="__('Workspaces')">
    <x-page-header :title="__('Workspaces')" />

    <form class="mb-4 flex gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search workspaces') }}" class="input max-w-xs">
        <button class="btn btn-secondary">{{ __('Search') }}</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Workspace') }}</th><th>{{ __('Owner') }}</th><th>{{ __('Members') }}</th><th>{{ __('Subscription') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($workspaces as $ws)
                <tr x-data="{ edit: false }">
                    <td><p class="font-medium">{{ $ws->name }}</p><p class="text-xs text-slate-500">{{ $ws->created_at->format('d M Y') }}</p></td>
                    <td class="text-sm">{{ $ws->owner?->name }}<br><span class="text-xs text-slate-500">{{ $ws->owner?->email }}</span></td>
                    <td>{{ $ws->members_count }}</td>
                    <td>
                        <div x-show="!edit">
                            <p class="text-sm">{{ $ws->plan?->name ?? '—' }}</p>
                            <x-status-badge :status="$ws->subscription_status" />
                            @if ($ws->trial_ends_at) <p class="text-xs text-slate-500">{{ __('Trial ends') }} {{ $ws->trial_ends_at->format('d M Y') }}</p> @endif
                        </div>
                        <form x-cloak x-show="edit" method="POST" action="{{ route('admin.workspaces.update', $ws) }}" class="flex flex-wrap gap-2">
                            @csrf @method('PUT')
                            <select name="plan_id" class="input !w-auto !py-1.5" aria-label="{{ __('Plan') }}">
                                <option value="">{{ __('No plan') }}</option>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected($ws->plan_id === $plan->id)>{{ $plan->name }}</option>
                                @endforeach
                            </select>
                            <select name="subscription_status" class="input !w-auto !py-1.5" aria-label="{{ __('Status') }}">
                                @foreach ($statuses as $s)
                                    <option value="{{ $s }}" @selected($ws->subscription_status === $s)>{{ __(ucfirst(str_replace('_', ' ', $s))) }}</option>
                                @endforeach
                            </select>
                            <input type="date" name="trial_ends_at" value="{{ $ws->trial_ends_at?->format('Y-m-d') }}" class="input !w-auto !py-1.5" aria-label="{{ __('Trial ends') }}">
                            <button class="btn btn-primary !py-1.5">{{ __('Save') }}</button>
                        </form>
                    </td>
                    <td class="text-right"><button type="button" @click="edit = !edit" class="text-sm text-brand-600 hover:underline" x-text="edit ? @js(__('Cancel')) : @js(__('Edit'))"></button></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500">{{ __('No workspaces found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $workspaces->links() }}</div>
</x-layouts.app>

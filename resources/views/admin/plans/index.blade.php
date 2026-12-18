<x-layouts.app :title="__('Plans')">
    <x-page-header :title="__('Subscription plans')" :subtitle="__('Shown on the Pricing page. Limits of -1 mean unlimited.')">
        <a href="{{ route('admin.plans.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New plan') }}</a>
    </x-page-header>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Plan') }}</th><th>{{ __('Monthly') }}</th><th>{{ __('Yearly') }}</th><th>{{ __('Trial') }}</th><th>{{ __('Workspaces') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($plans as $plan)
                <tr>
                    <td>
                        <p class="font-medium">{{ $plan->name }}
                            @if ($plan->is_default) <span class="badge bg-brand-50 text-brand-700">{{ __('Default') }}</span> @endif
                            @if ($plan->is_featured) <span class="badge bg-accent-500/10 text-accent-500">{{ __('Featured') }}</span> @endif
                        </p>
                        <p class="text-xs text-slate-500">{{ $plan->slug }}</p>
                    </td>
                    <td>{{ $plan->formattedPrice('monthly') }}</td>
                    <td>{{ $plan->formattedPrice('yearly') }}</td>
                    <td>{{ trans_choice('{0} None|{1} :count day|[2,*] :count days', $plan->trial_days, ['count' => $plan->trial_days]) }}</td>
                    <td>{{ $plan->workspaces_count }}</td>
                    <td><x-status-badge :status="$plan->is_active ? 'active' : 'inactive'" /></td>
                    <td class="text-right whitespace-nowrap">
                        <a href="{{ route('admin.plans.edit', $plan) }}" class="text-sm text-brand-600 hover:underline">{{ __('Edit') }}</a>
                        @if ($plan->workspaces_count === 0)
                            <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="ml-3 inline" onsubmit="return confirm(@js(__('Delete this plan?')))">
                                @csrf @method('DELETE')
                                <button class="text-sm text-rose-600 hover:underline">{{ __('Delete') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-sm text-slate-500">{{ __('No plans yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>

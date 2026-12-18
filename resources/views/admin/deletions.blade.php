<x-layouts.app :title="__('Data deletion requests')">
    <x-page-header :title="__('Data deletion requests')" :subtitle="__('Complete each request within 30 days. Meta callback requests are matched to connected accounts in Phase 2.')" />
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Source') }}</th><th>{{ __('Who') }}</th><th>{{ __('Status') }}</th><th>{{ __('Received') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($deletions as $d)
                <tr>
                    <td class="font-mono text-xs">{{ $d->confirmation_code }}</td>
                    <td class="text-sm">{{ __(str_replace('_', ' ', ucfirst($d->source))) }}</td>
                    <td class="text-sm">
                        {{ $d->email ?? ($d->meta_user_id ? 'Meta user '.$d->meta_user_id : '—') }}
                        @if ($d->user) <br><a href="{{ route('admin.users.show', $d->user) }}" class="text-xs text-brand-600 hover:underline">{{ __('View account') }}</a> @endif
                        @if ($d->notes) <p class="mt-1 text-xs text-slate-500">{{ $d->notes }}</p> @endif
                    </td>
                    <td><x-status-badge :status="$d->status" /></td>
                    <td class="text-xs text-slate-500">{{ $d->created_at->format('d M Y') }}</td>
                    <td class="text-right">
                        @if ($d->status === 'pending')
                            <form method="POST" action="{{ route('admin.deletions.complete', $d) }}" class="flex justify-end gap-2">
                                @csrf @method('PUT')
                                <button name="status" value="completed" class="btn btn-primary !px-3 !py-1.5 text-xs">{{ __('Mark completed') }}</button>
                                <button name="status" value="rejected" class="btn btn-secondary !px-3 !py-1.5 text-xs">{{ __('Reject') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">{{ __('No requests.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $deletions->links() }}</div>
</x-layouts.app>

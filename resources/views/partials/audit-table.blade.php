<div class="card overflow-x-auto">
    <table class="table">
        <thead>
        <tr>
            <th>{{ __('When') }}</th>
            <th>{{ __('Who') }}</th>
            <th>{{ __('Action') }}</th>
            @if ($showWorkspace) <th>{{ __('Workspace') }}</th> @endif
            <th>{{ __('IP') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td class="whitespace-nowrap text-xs text-slate-500" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</td>
                <td class="text-sm">{{ $log->user?->name ?? __('System') }}<br><span class="text-xs text-slate-500">{{ $log->user?->email }}</span></td>
                <td>
                    <code class="text-xs">{{ $log->action }}</code>
                    @if ($log->meta)
                        <p class="mt-1 max-w-md truncate text-xs text-slate-500" title="{{ json_encode($log->meta) }}">{{ json_encode($log->meta) }}</p>
                    @endif
                </td>
                @if ($showWorkspace) <td class="text-sm">{{ $log->workspace?->name ?? '—' }}</td> @endif
                <td class="text-xs text-slate-500">{{ $log->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500">{{ __('No activity yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>

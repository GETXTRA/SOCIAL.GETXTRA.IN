<x-layouts.app :title="__('Contact messages')">
    <x-page-header :title="__('Contact and demo requests')" />
    <div class="space-y-4">
        @forelse ($messages as $m)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-medium">{{ $m->name }} · <a href="mailto:{{ $m->email }}" class="text-brand-600 hover:underline">{{ $m->email }}</a> @if ($m->phone) · {{ $m->phone }} @endif</p>
                        <p class="text-sm text-slate-500">{{ $m->subject }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge {{ $m->type === 'demo' ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-600 dark:bg-slate-800' }}">{{ __(ucfirst($m->type)) }}</span>
                        <x-status-badge :status="$m->status" />
                        <span class="text-xs text-slate-500">{{ $m->created_at->diffForHumans() }}</span>
                    </div>
                </div>
                <p class="mt-3 text-sm whitespace-pre-line text-slate-700 dark:text-slate-300">{{ $m->message }}</p>
            </div>
        @empty
            <div class="card p-10 text-center text-sm text-slate-500">{{ __('No messages yet.') }}</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $messages->links() }}</div>
</x-layouts.app>

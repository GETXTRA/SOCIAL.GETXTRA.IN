<div class="flex flex-wrap gap-1.5">
    @foreach ($post->targets as $target)
        @php
            $color = match ($target->status) {
                'published' => 'border-emerald-300 text-emerald-700 dark:text-emerald-300',
                'failed' => 'border-rose-300 text-rose-700 dark:text-rose-300',
                'processing' => 'border-amber-300 text-amber-700 dark:text-amber-300',
                default => 'border-slate-200 text-slate-600 dark:border-slate-700 dark:text-slate-300',
            };
        @endphp
        <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs {{ $color }}" title="{{ $target->error }}">
            <x-icon :name="$target->account?->platform ?? 'link'" class="size-3" />
            {{ $target->account?->displayName() ?? __('Removed account') }}
        </span>
    @endforeach
</div>

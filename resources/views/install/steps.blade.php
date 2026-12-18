<ol class="mb-8 flex items-center gap-2 text-xs font-medium">
    @foreach ([1 => __('Requirements'), 2 => __('Database'), 3 => __('Admin account')] as $n => $label)
        <li class="flex flex-1 items-center gap-2">
            <span @class([
                'flex size-6 shrink-0 items-center justify-center rounded-full',
                'bg-brand-600 text-white' => $n <= $step,
                'bg-slate-200 text-slate-500 dark:bg-slate-800' => $n > $step,
            ])>{{ $n < $step ? '✓' : $n }}</span>
            <span @class(['hidden sm:inline', 'text-slate-900 dark:text-white' => $n === $step, 'text-slate-400' => $n !== $step])>{{ $label }}</span>
            @if ($n < 3) <span class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></span> @endif
        </li>
    @endforeach
</ol>

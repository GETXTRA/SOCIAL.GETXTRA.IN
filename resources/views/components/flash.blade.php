@if (session('status'))
    <div x-data="{ show: true }" x-show="show" x-transition
         class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300" role="status">
        <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0" />
        <p class="flex-1 break-words">{{ session('status') }}</p>
        <button type="button" @click="show = false" class="opacity-60 hover:opacity-100" aria-label="{{ __('Dismiss') }}"><x-icon name="x" class="size-4" /></button>
    </div>
@endif
@if ($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300" role="alert">
        <x-icon name="exclamation" class="mt-0.5 size-5 shrink-0" />
        <ul class="flex-1 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<x-layouts.site :title="__('Data deletion status')">
    <div class="mx-auto max-w-xl px-4 py-20 text-center">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><x-icon name="trash" class="size-7" /></span>
        <h1 class="mt-6 text-2xl font-bold text-slate-900 dark:text-white">{{ __('Data deletion request') }}</h1>
        <p class="mt-2 text-sm text-slate-500">{{ __('Confirmation code') }}: <code class="font-mono font-semibold text-slate-900 dark:text-white">{{ $deletion->confirmation_code }}</code></p>
        <div class="card mt-8 p-6 text-left">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Status') }}</dt><dd><x-status-badge :status="$deletion->status" /></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Received') }}</dt><dd>{{ $deletion->created_at->translatedFormat('d M Y, H:i') }}</dd></div>
                @if ($deletion->completed_at)
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('Completed') }}</dt><dd>{{ $deletion->completed_at->translatedFormat('d M Y, H:i') }}</dd></div>
                @endif
            </dl>
        </div>
        <p class="mt-6 text-sm text-slate-500">{{ __('We complete deletion requests within 30 days. Keep this page’s address to check the status.') }}</p>
    </div>
</x-layouts.site>

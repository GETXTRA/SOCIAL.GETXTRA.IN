<form method="POST" action="{{ route('locale') }}" class="inline">
    @csrf
    <label class="sr-only" for="locale-switch">{{ __('Language') }}</label>
    <select id="locale-switch" name="locale" onchange="this.form.submit()"
            class="rounded-lg border-0 bg-transparent py-1.5 pr-7 pl-2 text-sm text-slate-600 focus:ring-2 focus:ring-brand-500 dark:text-slate-300">
        @foreach (config('socialxtra.locales') as $code => $label)
            <option value="{{ $code }}" @selected(app()->getLocale() === $code) class="text-slate-900">{{ $label }}</option>
        @endforeach
    </select>
</form>

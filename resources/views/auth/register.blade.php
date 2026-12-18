<x-layouts.guest :title="__('Create account')">
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Start your free trial') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('No credit card required.') }}</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="name" :label="__('Your name')" required autofocus autocomplete="name" />
        <x-field name="email" type="email" :label="__('Work email')" :value="$email" required autocomplete="email" />
        <x-field name="workspace" :label="__('Brand or business name')" required maxlength="100" :help="__('This becomes your first workspace. You can add more later.')" />
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password" :help="__('At least 8 characters, with letters and numbers.')" />
        <x-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
        <label class="flex items-start gap-2 text-sm text-slate-600 dark:text-slate-400">
            <input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(old('terms'))>
            <span>{!! __('I agree to the :terms and :privacy.', [
                'terms' => '<a href="'.e(route('legal.terms')).'" target="_blank" class="text-brand-600 hover:underline dark:text-brand-400">'.e(__('Terms and Conditions')).'</a>',
                'privacy' => '<a href="'.e(route('legal.privacy')).'" target="_blank" class="text-brand-600 hover:underline dark:text-brand-400">'.e(__('Privacy Policy')).'</a>',
            ]) !!}</span>
        </label>
        @error('terms') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
        <button class="btn btn-primary w-full">{{ __('Create account') }}</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ __('Sign in') }}</a></p>
</x-layouts.guest>

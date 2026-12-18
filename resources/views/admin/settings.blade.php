<x-layouts.app :title="__('Platform settings')">
    <x-page-header :title="__('Platform settings')" />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6" x-data="{ tab: 'general' }">
        @csrf @method('PUT')

        <nav class="flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800">
            @foreach (['general' => __('General'), 'auth' => __('Registration'), 'mail' => __('Email'), 'meta' => __('Meta API'), 'maintenance' => __('Maintenance')] as $key => $label)
                <button type="button" @click="tab = '{{ $key }}'" class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap"
                        :class="tab === '{{ $key }}' ? 'border-brand-600 text-brand-700 dark:text-brand-300' : 'border-transparent text-slate-500'">{{ $label }}</button>
            @endforeach
        </nav>

        <div x-show="tab === 'general'" class="card max-w-3xl space-y-4 p-6">
            <x-field name="brand_name" :label="__('Site name')" :value="$s->get('brand.name', config('socialxtra.brand.name'))" required />
            <x-field name="brand_tagline" :label="__('Tagline')" :value="$s->get('brand.tagline', config('socialxtra.brand.tagline'))" />
            <x-field name="brand_support_email" type="email" :label="__('Support email')" :value="$s->get('brand.support_email', config('socialxtra.brand.support_email'))" />
            <x-field name="trial_days" type="number" min="0" max="365" :label="__('Fallback trial days')" :value="$s->get('billing.trial_days', config('socialxtra.default_trial_days'))" :help="__('Used when the default plan has no trial length.')" required />
        </div>

        <div x-cloak x-show="tab === 'auth'" class="card max-w-3xl space-y-4 p-6">
            <label class="flex items-center gap-3 text-sm"><input type="checkbox" name="registration_enabled" value="1" class="rounded border-slate-300 text-brand-600" @checked($s->bool('auth.registration_enabled', true))> {{ __('Allow new sign-ups') }}</label>
            <label class="flex items-center gap-3 text-sm"><input type="checkbox" name="require_email_verification" value="1" class="rounded border-slate-300 text-brand-600" @checked($s->bool('auth.require_email_verification'))> {{ __('Require email verification (set up Email first)') }}</label>
        </div>

        <div x-cloak x-show="tab === 'mail'" class="card max-w-3xl space-y-4 p-6">
            <div>
                <label class="label" for="mail_mailer">{{ __('Mail driver') }}</label>
                <select id="mail_mailer" name="mail_mailer" class="input">
                    @foreach (['log' => __('Log only (no emails sent)'), 'smtp' => 'SMTP', 'sendmail' => 'Sendmail'] as $v => $l)
                        <option value="{{ $v }}" @selected($s->get('mail.mailer', 'log') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-4 sm:grid-cols-[1fr_120px_140px]">
                <x-field name="mail_host" :label="__('SMTP host')" :value="$s->get('mail.host')" placeholder="mail.yourdomain.com" />
                <x-field name="mail_port" type="number" :label="__('Port')" :value="$s->get('mail.port', 587)" />
                <div>
                    <label class="label" for="mail_scheme">{{ __('Encryption') }}</label>
                    <select id="mail_scheme" name="mail_scheme" class="input">
                        <option value="">{{ __('Auto (STARTTLS)') }}</option>
                        <option value="smtps" @selected($s->get('mail.scheme') === 'smtps')>SSL (465)</option>
                    </select>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="mail_username" :label="__('Username')" :value="$s->get('mail.username')" autocomplete="off" />
                <x-field name="mail_password" type="password" :label="__('Password')" autocomplete="new-password" :placeholder="$secretsSet['mail.password'] ? '••••••••' : ''" :help="__('Leave empty to keep the saved password. Stored encrypted.')" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="mail_from_address" type="email" :label="__('From address')" :value="$s->get('mail.from_address')" />
                <x-field name="mail_from_name" :label="__('From name')" :value="$s->get('mail.from_name')" />
            </div>
        </div>

        <div x-cloak x-show="tab === 'meta'" class="max-w-4xl space-y-6">
            <div class="card space-y-4 p-6">
                <p class="text-sm text-slate-500">{{ __('Create an app at developers.facebook.com (type: Business), add “Facebook Login for Business”, “Instagram Graph API” and “Webhooks”, then paste its credentials here. Publishing and inbox features use these from Phase 2.') }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="meta_app_id" :label="__('App ID')" :value="$s->get('meta.app_id')" inputmode="numeric" />
                    <x-field name="meta_app_secret" type="password" :label="__('App secret')" autocomplete="new-password" :placeholder="$secretsSet['meta.app_secret'] ? '••••••••' : ''" :help="__('Leave empty to keep the saved secret. Stored encrypted.')" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="meta_graph_version" :label="__('Graph API version')" :value="$s->get('meta.graph_version', config('meta.graph_version'))" placeholder="v23.0" />
                    <x-field name="meta_webhook_verify_token" type="password" :label="__('Webhook verify token')" autocomplete="new-password" :placeholder="$secretsSet['meta.webhook_verify_token'] ? '••••••••' : ''" />
                </div>
                <div class="rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800/50">
                    <p class="font-semibold">{{ __('URLs for your Meta app settings') }}</p>
                    <dl class="mt-2 space-y-1 text-xs">
                        <div><dt class="inline text-slate-500">{{ __('Privacy Policy URL') }}:</dt> <dd class="inline font-mono">{{ route('legal.privacy') }}</dd></div>
                        <div><dt class="inline text-slate-500">{{ __('Terms of Service URL') }}:</dt> <dd class="inline font-mono">{{ route('legal.terms') }}</dd></div>
                        <div><dt class="inline text-slate-500">{{ __('Data Deletion Callback URL') }}:</dt> <dd class="inline font-mono">{{ route('meta.data-deletion') }}</dd></div>
                        <div><dt class="inline text-slate-500">{{ __('Data Deletion Instructions URL') }}:</dt> <dd class="inline font-mono">{{ route('legal.data-deletion') }}</dd></div>
                    </dl>
                </div>
            </div>
            <div>
                <h3 class="mb-3 font-semibold">{{ __('Permissions to submit for App Review') }}</h3>
                @include('site.partials.meta-permissions', ['platform' => null])
            </div>
        </div>

        <div x-cloak x-show="tab === 'maintenance'" class="card max-w-3xl space-y-4 p-6">
            <label class="flex items-center gap-3 text-sm"><input type="checkbox" name="maintenance_enabled" value="1" class="rounded border-slate-300 text-brand-600" @checked($s->bool('maintenance.enabled'))> {{ __('Maintenance mode (only super admins can use the site)') }}</label>
            <x-field name="maintenance_message" type="textarea" rows="2" :label="__('Message shown to visitors')" :value="$s->get('maintenance.message')" maxlength="500" />
        </div>

        <button class="btn btn-primary">{{ __('Save settings') }}</button>
    </form>

    <form method="POST" action="{{ route('admin.settings.test-mail') }}" class="mt-4">
        @csrf
        <button class="btn btn-secondary">{{ __('Send test email to me') }}</button>
    </form>
</x-layouts.app>

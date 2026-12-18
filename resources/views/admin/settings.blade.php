<x-layouts.app :title="__('Settings')">
    <x-page-header :title="__('App settings')" />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6" x-data="{ tab: 'meta' }">
        @csrf @method('PUT')

        <nav class="flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800">
            @foreach (['meta' => __('Meta API'), 'general' => __('General'), 'maintenance' => __('Maintenance')] as $key => $label)
                <button type="button" @click="tab = '{{ $key }}'" class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap"
                        :class="tab === '{{ $key }}' ? 'border-brand-600 text-brand-700 dark:text-brand-300' : 'border-transparent text-slate-500'">{{ $label }}</button>
            @endforeach
        </nav>

        <div x-show="tab === 'general'" x-cloak class="card max-w-3xl space-y-4 p-6">
            <x-field name="brand_name" :label="__('App name')" :value="$s->get('brand.name', config('socialxtra.brand.name'))" required />
        </div>

        <div x-show="tab === 'meta'" class="max-w-4xl space-y-6">
            <div class="card space-y-4 p-6">
                <p class="text-sm text-slate-500">{{ __('Create an app at developers.facebook.com (type: Business), add “Facebook Login for Business”, then paste its credentials here. You are the app’s admin, so publishing to your own Pages and Instagram works without Meta App Review.') }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="meta_app_id" :label="__('App ID')" :value="$s->get('meta.app_id')" inputmode="numeric" />
                    <x-field name="meta_app_secret" type="password" :label="__('App secret')" autocomplete="new-password" :placeholder="$secretsSet['meta.app_secret'] ? '••••••••' : ''" :help="__('Leave empty to keep the saved secret. Stored encrypted.')" />
                </div>
                <x-field name="meta_login_config_id" :label="__('Login for Business configuration ID (recommended)')" :value="$s->get('meta.login_config_id')" inputmode="numeric"
                         :help="__('Facebook Login for Business → Configurations → Create: token type “User access token”, with the permissions listed below. Leave empty to request permissions directly.')" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="meta_graph_version" :label="__('Graph API version')" :value="$s->get('meta.graph_version', config('meta.graph_version'))" placeholder="v23.0" />
                    <x-field name="meta_webhook_verify_token" type="password" :label="__('Webhook verify token')" autocomplete="new-password" :placeholder="$secretsSet['meta.webhook_verify_token'] ? '••••••••' : ''" />
                </div>
                <div class="rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800/50">
                    <p class="font-semibold">{{ __('URLs for your Meta app settings') }}</p>
                    <dl class="mt-2 space-y-1 text-xs">
                        <div><dt class="inline text-slate-500">{{ __('Valid OAuth Redirect URI') }}:</dt> <dd class="inline font-mono break-all">{{ route('accounts.callback') }}</dd></div>
                        <div><dt class="inline text-slate-500">{{ __('Privacy Policy URL') }}:</dt> <dd class="inline font-mono break-all">{{ route('legal.privacy') }}</dd></div>
                        <div><dt class="inline text-slate-500">{{ __('Terms of Service URL') }}:</dt> <dd class="inline font-mono break-all">{{ route('legal.terms') }}</dd></div>
                        <div><dt class="inline text-slate-500">{{ __('Data Deletion Callback URL') }}:</dt> <dd class="inline font-mono break-all">{{ route('meta.data-deletion') }}</dd></div>
                        <div><dt class="inline text-slate-500">{{ __('Data Deletion Instructions URL') }}:</dt> <dd class="inline font-mono break-all">{{ route('legal.data-deletion') }}</dd></div>
                    </dl>
                </div>
            </div>
            <div>
                <h3 class="mb-3 font-semibold">{{ __('Permissions to request in your Meta app') }}</h3>
                @include('partials.meta-permissions', ['platform' => null])
            </div>
        </div>

        <div x-cloak x-show="tab === 'maintenance'" class="card max-w-3xl space-y-4 p-6">
            <label class="flex items-center gap-3 text-sm"><input type="checkbox" name="maintenance_enabled" value="1" class="rounded border-slate-300 text-brand-600" @checked($s->bool('maintenance.enabled'))> {{ __('Maintenance mode (only you can use the app)') }}</label>
            <x-field name="maintenance_message" type="textarea" rows="2" :label="__('Message shown to visitors')" :value="$s->get('maintenance.message')" maxlength="500" />
        </div>

        <button class="btn btn-primary">{{ __('Save settings') }}</button>
    </form>
</x-layouts.app>

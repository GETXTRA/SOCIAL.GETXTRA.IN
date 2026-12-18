<x-layouts.app :title="__('Accounts')">
    <x-page-header :title="__('Connected accounts')" :subtitle="__('Facebook Pages and the Instagram professional accounts linked to them.')">
        @if ($configured)
            <a href="{{ route('accounts.connect') }}" class="btn btn-primary"><x-icon name="facebook" class="size-4" /> {{ $accounts->isEmpty() ? __('Connect with Facebook') : __('Connect more / reconnect') }}</a>
        @endif
    </x-page-header>

    @unless ($configured)
        <div class="card mb-6 p-6">
            <h2 class="font-semibold">{{ __('Set up your Meta app first') }}</h2>
            <ol class="mt-3 list-decimal space-y-1 pl-5 text-sm text-slate-600 dark:text-slate-400">
                <li>{!! __('Create an app at :link (type: Business) and add “Facebook Login for Business”.', ['link' => '<a href="https://developers.facebook.com/apps" target="_blank" rel="noopener" class="text-brand-600 underline">developers.facebook.com</a>']) !!}</li>
                <li>{{ __('In Facebook Login for Business → Settings, add this Valid OAuth Redirect URI:') }} <code class="text-xs break-all">{{ $redirectUri }}</code></li>
                <li>{{ __('Paste the App ID and App Secret in App settings → Meta API.') }}</li>
            </ol>
            @if (auth()->user()->is_super_admin)
                <a href="{{ route('admin.settings.edit') }}" class="btn btn-secondary mt-4">{{ __('Open App settings') }}</a>
            @endif
        </div>
    @endunless

    @if ($accounts->isEmpty())
        @if ($configured)
            <div class="card p-10 text-center">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10"><x-icon name="link" class="size-7" /></span>
                <h2 class="mt-4 font-semibold">{{ __('No accounts yet') }}</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">{{ __('Click Connect, log in with the Facebook profile that manages your Pages, and select the Pages and Instagram accounts to use.') }}</p>
            </div>
        @endif
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($accounts as $account)
                <div class="card flex items-start gap-4 p-5">
                    <div class="relative shrink-0">
                        @if ($account->avatar_url)
                            <img src="{{ $account->avatar_url }}" alt="" class="size-12 rounded-full object-cover" referrerpolicy="no-referrer">
                        @else
                            <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800"><x-icon name="user" /></span>
                        @endif
                        <span @class(['absolute -right-1 -bottom-1 rounded-full p-1 text-white', 'bg-[#1877F2]' => ! $account->isInstagram(), 'bg-linear-to-br from-[#f58529] via-[#dd2a7b] to-[#8134af]' => $account->isInstagram()])>
                            <x-icon :name="$account->platform" class="size-3" />
                        </span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $account->displayName() }}</p>
                        <p class="text-xs text-slate-500">{{ $account->isInstagram() ? __('Instagram professional account') : __('Facebook Page') }}</p>
                        @if ($account->isActive())
                            <span class="badge mt-2 bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ __('Connected') }}</span>
                        @else
                            <span class="badge mt-2 bg-rose-100 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">{{ __('Needs reconnecting') }}</span>
                            <p class="mt-1 text-xs text-rose-600">{{ $account->last_error }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('accounts.destroy', $account) }}" onsubmit="return confirm(@js(__('Disconnect :name? Its scheduled posts will no longer go to this account.', ['name' => $account->displayName()])))">
                        @csrf @method('DELETE')
                        <button class="text-slate-400 hover:text-rose-600" title="{{ __('Disconnect') }}"><x-icon name="trash" class="size-4" /></button>
                    </form>
                </div>
            @endforeach
        </div>

        @foreach ($connections as $connection)
            <div class="mt-6 flex flex-wrap items-center gap-3 text-sm text-slate-500">
                <span>{{ __('Facebook login: :name', ['name' => $connection->name]) }} · {{ trans_choice('{1} :count account|[2,*] :count accounts', $connection->accounts_count, ['count' => $connection->accounts_count]) }}</span>
                <form method="POST" action="{{ route('accounts.sync', $connection) }}">
                    @csrf
                    <button class="text-brand-600 hover:underline">{{ __('Refresh accounts and tokens') }}</button>
                </form>
            </div>
        @endforeach
    @endif

    <p class="mt-8 text-xs text-slate-500">{{ __('Personal Instagram accounts and personal Facebook profiles cannot be managed through Meta’s API. Switch Instagram to a Business or Creator account and link it to a Facebook Page.') }}</p>
</x-layouts.app>

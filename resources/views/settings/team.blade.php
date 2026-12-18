<x-layouts.app :title="__('Team')">
    <x-page-header :title="__('Settings')" />
    @include('settings.nav')

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card overflow-x-auto lg:col-span-2">
            <div class="flex items-center justify-between p-6 pb-2">
                <h2 class="font-semibold">{{ __('Members') }}</h2>
                <span class="text-sm text-slate-500">{{ $members->count() }} / {{ $limit === -1 ? '∞' : $limit }}</span>
            </div>
            <table class="table">
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($members as $member)
                    @php $isOwner = $member->id === $workspace->owner_id; $isMe = $member->id === auth()->id(); @endphp
                    <tr>
                        <td>
                            <p class="font-medium">{{ $member->name }} @if ($isMe) <span class="text-xs text-slate-400">({{ __('you') }})</span> @endif</p>
                            <p class="text-xs text-slate-500">{{ $member->email }}</p>
                        </td>
                        <td>
                            @if ($isOwner || $isMe)
                                <span class="badge bg-slate-100 dark:bg-slate-800">{{ __(ucfirst($isOwner ? 'owner' : $member->pivot->role)) }}</span>
                            @else
                                <form method="POST" action="{{ route('settings.team.role', $member) }}">
                                    @csrf @method('PUT')
                                    <select name="role" class="input !w-auto !py-1.5" onchange="this.form.submit()" aria-label="{{ __('Role') }}">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role }}" @selected($member->pivot->role === $role)>{{ __(ucfirst($role)) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            @endif
                        </td>
                        <td class="text-right">
                            @unless ($isOwner || $isMe)
                                <form method="POST" action="{{ route('settings.team.remove', $member) }}" @submit="if (!confirm(@js(__('Remove :name from this workspace?', ['name' => $member->name])))) $event.preventDefault()">
                                    @csrf @method('DELETE')
                                    <button class="text-sm text-rose-600 hover:underline">{{ __('Remove') }}</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            @if ($invitations->isNotEmpty())
                <h3 class="px-6 pt-6 pb-2 text-sm font-semibold">{{ __('Pending invitations') }}</h3>
                <table class="table">
                    <tbody>
                    @foreach ($invitations as $invitation)
                        <tr>
                            <td>{{ $invitation->email }}</td>
                            <td>{{ __(ucfirst($invitation->role)) }}</td>
                            <td class="text-xs text-slate-500">{{ $invitation->isExpired() ? __('Expired') : __('Expires :time', ['time' => $invitation->expires_at->diffForHumans()]) }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('settings.team.invite.cancel', $invitation) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-sm text-rose-600 hover:underline">{{ __('Cancel') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="space-y-6">
            <form method="POST" action="{{ route('settings.team.invite') }}" class="card space-y-4 p-6">
                @csrf
                <h2 class="font-semibold">{{ __('Invite someone') }}</h2>
                <x-field name="email" type="email" :label="__('Email')" required />
                <div>
                    <label class="label" for="invite-role">{{ __('Role') }}</label>
                    <select id="invite-role" name="role" class="input">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('role', 'editor') === $role)>{{ __(ucfirst($role)) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary w-full">{{ __('Send invitation') }}</button>
            </form>

            <div class="card p-6 text-sm">
                <h3 class="font-semibold">{{ __('Roles') }}</h3>
                <dl class="mt-3 space-y-2 text-slate-600 dark:text-slate-400">
                    <div><dt class="inline font-medium text-slate-900 dark:text-white">{{ __('Owner') }}:</dt> <dd class="inline">{{ __('everything, including billing and deleting the workspace') }}</dd></div>
                    <div><dt class="inline font-medium text-slate-900 dark:text-white">{{ __('Admin') }}:</dt> <dd class="inline">{{ __('team, accounts, content, approvals and automations') }}</dd></div>
                    <div><dt class="inline font-medium text-slate-900 dark:text-white">{{ __('Editor') }}:</dt> <dd class="inline">{{ __('create and publish content, reply to messages') }}</dd></div>
                    <div><dt class="inline font-medium text-slate-900 dark:text-white">{{ __('Viewer') }}:</dt> <dd class="inline">{{ __('view analytics only') }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</x-layouts.app>

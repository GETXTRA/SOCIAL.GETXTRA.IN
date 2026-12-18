<x-layouts.app :title="__('Users')">
    <x-page-header :title="__('Users')" />

    <form class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search name or email') }}" class="input max-w-xs">
        <select name="status" class="input !w-auto">
            <option value="">{{ __('All statuses') }}</option>
            <option value="active" @selected($status === 'active')>{{ __('Active') }}</option>
            <option value="suspended" @selected($status === 'suspended')>{{ __('Suspended') }}</option>
        </select>
        <button class="btn btn-secondary">{{ __('Filter') }}</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('User') }}</th><th>{{ __('Workspaces') }}</th><th>{{ __('Status') }}</th><th>{{ __('2FA') }}</th><th>{{ __('Last sign-in') }}</th><th>{{ __('Joined') }}</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>
                        <a href="{{ route('admin.users.show', $u) }}" class="font-medium hover:underline">{{ $u->name }}</a>
                        @if ($u->is_super_admin) <span class="badge ml-1 bg-amber-100 text-amber-700">Admin</span> @endif
                        <br><span class="text-xs text-slate-500">{{ $u->email }}</span>
                    </td>
                    <td>{{ $u->workspaces_count }}</td>
                    <td><x-status-badge :status="$u->status" /></td>
                    <td>{{ $u->hasTwoFactorEnabled() ? '✓' : '—' }}</td>
                    <td class="text-xs text-slate-500">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td>
                    <td class="text-xs text-slate-500">{{ $u->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">{{ __('No users found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.app>

<x-layouts.app :title="__('Audit logs')">
    <x-page-header :title="__('Audit logs')" />
    <form class="mb-4 flex gap-2">
        <input type="search" name="action" value="{{ $action }}" placeholder="{{ __('Filter by action, e.g. auth. or admin.') }}" class="input max-w-xs">
        <button class="btn btn-secondary">{{ __('Filter') }}</button>
    </form>
    @include('partials.audit-table', ['logs' => $logs, 'showWorkspace' => true])
</x-layouts.app>

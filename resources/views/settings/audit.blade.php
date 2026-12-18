<x-layouts.app :title="__('Audit log')">
    <x-page-header :title="__('Settings')" />
    @include('settings.nav')
    @include('partials.audit-table', ['logs' => $logs, 'showWorkspace' => false])
</x-layouts.app>

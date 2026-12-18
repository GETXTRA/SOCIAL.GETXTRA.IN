<nav class="mb-8 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800">
    @foreach (array_filter([
        ['settings.workspace', __('Workspace')],
        auth()->user()->can('team.manage') ? ['settings.team', __('Team')] : null,
        ['settings.profile', __('Profile')],
        ['settings.security', __('Security')],
        auth()->user()->can('team.manage') ? ['settings.audit', __('Audit log')] : null,
    ]) as [$route, $label])
        <a href="{{ route($route) }}" @class([
            '-mb-px border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap',
            'border-brand-600 text-brand-700 dark:text-brand-300' => request()->routeIs($route),
            'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' => ! request()->routeIs($route),
        ])>{{ $label }}</a>
    @endforeach
</nav>

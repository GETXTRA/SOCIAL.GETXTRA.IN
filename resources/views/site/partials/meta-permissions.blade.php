@php
    $platform = $platform ?? null;
    $rows = collect(config('meta.features'))->filter(fn ($f) => $platform === null || in_array($f['platform'], [$platform, 'both'], true));
@endphp
<div class="card overflow-x-auto">
    <table class="table">
        <thead>
        <tr>
            <th>{{ __('Feature') }}</th>
            <th>{{ __('Meta permissions') }}</th>
            <th>{{ __('App Review') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($rows as $feature)
            <tr>
                <td class="align-top">
                    <p class="font-medium text-slate-900 dark:text-white">{{ __($feature['label']) }}</p>
                    @isset($feature['note'])
                        <p class="mt-1 text-xs text-slate-500">{{ __($feature['note']) }}</p>
                    @endisset
                </td>
                <td class="align-top">
                    <div class="flex flex-wrap gap-1">
                        @foreach ($feature['permissions'] as $permission)
                            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs dark:bg-slate-800">{{ $permission }}</code>
                        @endforeach
                    </div>
                </td>
                <td class="align-top">
                    @if ($feature['app_review'])
                        <span class="badge bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">{{ __('Required') }}</span>
                    @else
                        <span class="badge bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ __('Not required') }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="mt-3 text-xs text-slate-500">{{ __('Features marked “Required” need Meta App Review (Advanced Access) before they work for accounts outside the app’s own admins and testers.') }}</p>

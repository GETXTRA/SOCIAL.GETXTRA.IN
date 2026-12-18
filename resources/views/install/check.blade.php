@if ($ok)
    <span class="text-emerald-600 dark:text-emerald-400" title="OK"><x-icon name="check-circle" class="size-5" /></span>
@else
    <span class="text-rose-600 dark:text-rose-400" title="{{ __('Missing') }}"><x-icon name="exclamation" class="size-5" /></span>
@endif

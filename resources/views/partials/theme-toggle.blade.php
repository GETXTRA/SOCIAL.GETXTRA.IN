<button type="button" @click="$store.theme.toggle()" class="btn-ghost btn !p-2" aria-label="{{ __('Toggle dark mode') }}">
    <x-icon name="moon" class="size-5 dark:hidden" />
    <x-icon name="sun" class="hidden size-5 dark:block" />
</button>

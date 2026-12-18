@props(['status'])
@php
    $classes = match ($status) {
        'active', 'completed', 'ok', 'trialing' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
        'suspended', 'expired', 'rejected', 'cancelled', 'failed' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
        'past_due', 'pending', 'new' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
        default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    };
@endphp
<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>{{ __(str_replace('_', ' ', ucfirst($status))) }}</span>

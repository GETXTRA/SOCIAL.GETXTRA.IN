<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Notifications\SystemNotification;
use Illuminate\Console\Command;

class ExpireTrials extends Command
{
    protected $signature = 'socialxtra:expire-trials';

    protected $description = 'Mark ended free trials as expired, and warn owners 3 days before the end';

    public function handle(): int
    {
        $expired = 0;

        Workspace::with('owner')
            ->where('subscription_status', 'trialing')
            ->where('trial_ends_at', '<=', now())
            ->get()
            ->each(function (Workspace $workspace) use (&$expired) {
                $workspace->forceFill(['subscription_status' => 'expired'])->save();
                $workspace->owner?->notify(new SystemNotification(
                    __('Your free trial has ended'),
                    __('Choose a plan to keep using :workspace.', ['workspace' => $workspace->name]),
                    route('pricing'),
                ));
                $expired++;
            });

        Workspace::with('owner')
            ->where('subscription_status', 'trialing')
            ->whereBetween('trial_ends_at', [now()->addDays(3)->subHour(), now()->addDays(3)])
            ->get()
            ->each(function (Workspace $workspace) {
                $workspace->owner?->notify(new SystemNotification(
                    __('Your free trial ends in 3 days'),
                    __('Pick a plan to keep :workspace running without interruption.', ['workspace' => $workspace->name]),
                    route('pricing'),
                ));
            });

        $this->info("Expired {$expired} trial(s).");

        return self::SUCCESS;
    }
}

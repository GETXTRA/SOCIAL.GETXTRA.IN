<?php

namespace App\Actions;

use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

class CreateWorkspace
{
    /**
     * Create a workspace owned by $owner, start the default plan's free trial
     * and make it the owner's current workspace.
     */
    public function handle(User $owner, string $name, array $attributes = []): Workspace
    {
        return DB::transaction(function () use ($owner, $name, $attributes) {
            $plan = Plan::defaultPlan();
            $trialDays = $plan?->trial_days ?: (int) settings('billing.trial_days', config('socialxtra.default_trial_days'));

            $workspace = new Workspace(array_merge(['name' => $name], $attributes));
            $workspace->owner_id = $owner->id;
            $workspace->plan_id = $plan?->id;
            $workspace->subscription_status = 'trialing';
            $workspace->trial_ends_at = now()->addDays($trialDays);
            $workspace->save();

            $workspace->members()->attach($owner->id, ['role' => 'owner']);
            $owner->switchWorkspace($workspace);

            Audit::log('workspace.created', $workspace, ['plan' => $plan?->slug], $workspace->id, $owner->id);

            return $workspace;
        });
    }
}

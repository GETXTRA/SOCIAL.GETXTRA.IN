<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'owner_id' => User::factory(),
            'subscription_status' => 'trialing',
            'trial_ends_at' => now()->addDays(14),
            'timezone' => 'Asia/Kolkata',
            'default_language' => 'en',
            'onboarded_at' => now(),
        ];
    }

    public function notOnboarded(): static
    {
        return $this->state(fn () => ['onboarded_at' => null]);
    }

    /**
     * Attach the owner as a member with the "owner" role and make it their current workspace.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Workspace $workspace) {
            $workspace->members()->syncWithoutDetaching([$workspace->owner_id => ['role' => 'owner']]);
            $workspace->owner->forceFill(['current_workspace_id' => $workspace->id])->save();
        });
    }
}

<?php

namespace Tests;

use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Views reference compiled assets; tests do not need a Vite build.
        $this->withoutVite();
    }

    /**
     * A user who owns an onboarded workspace on the default plan.
     *
     * @return array{0: User, 1: Workspace}
     */
    protected function ownerWithWorkspace(array $userAttributes = []): array
    {
        $plan = Plan::factory()->create();
        $user = User::factory()->create($userAttributes);
        $workspace = Workspace::factory()->create(['owner_id' => $user->id, 'plan_id' => $plan->id]);

        return [$user->fresh(), $workspace];
    }

    protected function addMember(Workspace $workspace, string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $workspace->members()->attach($user->id, ['role' => $role]);
        $user->forceFill(['current_workspace_id' => $workspace->id])->save();

        return $user->fresh();
    }
}

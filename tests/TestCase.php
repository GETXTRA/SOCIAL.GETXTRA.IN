<?php

namespace Tests;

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
     * The installer's admin account with an onboarded workspace.
     *
     * @return array{0: User, 1: Workspace}
     */
    protected function ownerWithWorkspace(array $userAttributes = []): array
    {
        $user = User::factory()->superAdmin()->create($userAttributes);
        $workspace = Workspace::factory()->create(['owner_id' => $user->id]);

        return [$user->fresh(), $workspace];
    }
}

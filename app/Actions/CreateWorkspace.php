<?php

namespace App\Actions;

use App\Models\User;
use App\Models\Workspace;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

class CreateWorkspace
{
    /**
     * Create a workspace owned by $owner and make it their current workspace.
     */
    public function handle(User $owner, string $name, array $attributes = []): Workspace
    {
        return DB::transaction(function () use ($owner, $name, $attributes) {
            $workspace = new Workspace(array_merge(['name' => $name], $attributes));
            $workspace->owner_id = $owner->id;
            $workspace->save();

            $workspace->members()->attach($owner->id, ['role' => 'owner']);
            $owner->switchWorkspace($workspace);

            Audit::log('workspace.created', $workspace, workspaceId: $workspace->id, userId: $owner->id);

            return $workspace;
        });
    }
}

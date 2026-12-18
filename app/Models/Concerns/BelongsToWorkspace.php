<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tenant isolation for workspace-owned models.
 *
 * When a workspace is resolved for the request (SetCurrentWorkspace middleware),
 * every query is limited to that workspace and new records are assigned to it.
 * Outside a workspace context (console, super admin) no scope is applied, so
 * admin code must filter explicitly.
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $builder) {
            $current = app(CurrentWorkspace::class);

            if ($current->has()) {
                $builder->where($builder->getModel()->qualifyColumn('workspace_id'), $current->id());
            }
        });

        static::creating(function ($model) {
            $current = app(CurrentWorkspace::class);

            if ($model->workspace_id === null && $current->has()) {
                $model->workspace_id = $current->id();
            }
        });
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}

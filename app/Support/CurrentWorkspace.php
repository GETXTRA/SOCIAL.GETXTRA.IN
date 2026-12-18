<?php

namespace App\Support;

use App\Models\Workspace;

/**
 * Holds the workspace (tenant) resolved for the current request.
 * Registered as a scoped singleton, so it resets between requests and queue jobs.
 */
class CurrentWorkspace
{
    private ?Workspace $workspace = null;

    public function set(?Workspace $workspace): void
    {
        $this->workspace = $workspace;
    }

    public function get(): ?Workspace
    {
        return $this->workspace;
    }

    public function has(): bool
    {
        return $this->workspace !== null;
    }

    public function id(): ?int
    {
        return $this->workspace?->id;
    }

    /**
     * Run a callback with a different workspace as the current tenant
     * (used by queue jobs and the scheduler).
     */
    public function runAs(?Workspace $workspace, callable $callback): mixed
    {
        $previous = $this->workspace;
        $this->workspace = $workspace;

        try {
            return $callback();
        } finally {
            $this->workspace = $previous;
        }
    }
}

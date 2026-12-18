<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'timezone', 'industry', 'default_language', 'settings',
    ];

    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'plan_id' => 'integer',
            'settings' => 'array',
            'trial_ends_at' => 'datetime',
            'onboarded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Workspace $workspace) {
            $workspace->uuid ??= (string) Str::uuid();
            $workspace->slug ??= static::uniqueSlug($workspace->name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'workspace';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_user')->withPivot('role')->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(WorkspaceInvitation::class);
    }

    public function onTrial(): bool
    {
        return $this->subscription_status === 'trialing'
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    public function trialDaysLeft(): int
    {
        if (! $this->onTrial()) {
            return 0;
        }

        return (int) ceil(now()->diffInHours($this->trial_ends_at) / 24);
    }

    public function hasActiveAccess(): bool
    {
        return $this->onTrial() || in_array($this->subscription_status, ['active', 'past_due'], true);
    }

    public function hasFeature(string $feature): bool
    {
        return $this->hasActiveAccess() && $this->plan !== null && $this->plan->hasFeature($feature);
    }

    /**
     * -1 means unlimited, 0 means not allowed.
     */
    public function limit(string $key): int
    {
        if (! $this->hasActiveAccess() || $this->plan === null) {
            return 0;
        }

        return $this->plan->limit($key);
    }

    public function withinLimit(string $key, int $currentUsage): bool
    {
        $limit = $this->limit($key);

        return $limit === -1 || $currentUsage < $limit;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings ?? [], $key, $default);
    }
}

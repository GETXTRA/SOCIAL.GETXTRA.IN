<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Post extends Model
{
    use BelongsToWorkspace;

    public const KINDS = ['post', 'reel', 'story'];

    public const RECURRENCES = ['none', 'daily', 'weekly', 'monthly'];

    /** Statuses that can still be edited, moved or deleted freely. */
    public const EDITABLE = ['draft', 'scheduled'];

    protected $fillable = [
        'workspace_id', 'user_id', 'parent_id', 'kind', 'caption', 'first_comment', 'link',
        'status', 'scheduled_at', 'published_at', 'recurrence', 'recurrence_until',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
            'recurrence_until' => 'date',
            'workspace_id' => 'integer',
        ];
    }

    public function workspaceModel(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'post_media')->withPivot('position')->orderByPivot('position');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PostTarget::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE, true);
    }

    /**
     * Recompute the overall status from the per-account results.
     */
    public function refreshStatus(): void
    {
        $statuses = $this->targets()->pluck('status');

        if ($statuses->isEmpty() || $statuses->contains(fn ($s) => in_array($s, ['pending', 'processing'], true))) {
            return;
        }

        $published = $statuses->filter(fn ($s) => $s === 'published')->count();

        $this->forceFill([
            'status' => match (true) {
                $published === $statuses->count() => 'published',
                $published === 0 => 'failed',
                default => 'partial',
            },
            'published_at' => $published > 0 ? ($this->published_at ?? now()) : null,
        ])->save();
    }

    public function nextOccurrence(): ?Carbon
    {
        if ($this->recurrence === 'none' || $this->scheduled_at === null) {
            return null;
        }

        $next = match ($this->recurrence) {
            'daily' => $this->scheduled_at->copy()->addDay(),
            'weekly' => $this->scheduled_at->copy()->addWeek(),
            'monthly' => $this->scheduled_at->copy()->addMonthNoOverflow(),
        };

        if ($this->recurrence_until && $next->gt($this->recurrence_until->copy()->endOfDay())) {
            return null;
        }

        return $next;
    }

    public function excerpt(int $length = 80): string
    {
        return Str::limit((string) $this->caption, $length) ?: __('(no caption)');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostTarget extends Model
{
    protected $fillable = [
        'post_id', 'social_account_id', 'status', 'container_id', 'remote_id', 'permalink',
        'error', 'attempts', 'processing_since', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'processing_since' => 'datetime',
            'published_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class)->withoutGlobalScopes();
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id')->withoutGlobalScopes();
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['published', 'failed'], true);
    }
}

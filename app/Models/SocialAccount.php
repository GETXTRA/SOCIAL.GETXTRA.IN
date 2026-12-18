<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAccount extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'workspace_id', 'meta_connection_id', 'platform', 'external_id', 'page_id', 'name', 'username',
        'avatar_url', 'access_token', 'status', 'last_error', 'token_checked_at',
    ];

    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'token_checked_at' => 'datetime',
            'workspace_id' => 'integer',
        ];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(MetaConnection::class, 'meta_connection_id');
    }

    public function isInstagram(): bool
    {
        return $this->platform === 'instagram';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function displayName(): string
    {
        return $this->isInstagram() && $this->username ? '@'.$this->username : $this->name;
    }

    public function markNeedsReconnect(string $error): void
    {
        $this->forceFill(['status' => 'needs_reconnect', 'last_error' => $error])->save();
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetaConnection extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['workspace_id', 'meta_user_id', 'name', 'user_token', 'token_expires_at', 'scopes'];

    protected $hidden = ['user_token'];

    protected function casts(): array
    {
        return [
            'user_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'scopes' => 'array',
        ];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DataDeletionRequest extends Model
{
    protected $fillable = ['source', 'user_id', 'email', 'meta_user_id', 'status', 'notes', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (DataDeletionRequest $request) {
            $request->confirmation_code ??= Str::upper(Str::random(12));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

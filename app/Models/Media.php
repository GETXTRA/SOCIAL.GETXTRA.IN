<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Media extends Model
{
    use BelongsToWorkspace;

    protected $table = 'media';

    protected $fillable = ['workspace_id', 'path', 'original_name', 'mime', 'type', 'size', 'width', 'height'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Media $media) => $media->uuid ??= (string) Str::uuid());

        static::deleted(function (Media $media) {
            Storage::disk('local')->delete([$media->path, $media->variantPath('ig')]);
        });
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_media');
    }

    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    public function extension(): string
    {
        return pathinfo($this->path, PATHINFO_EXTENSION);
    }

    public function variantPath(string $variant): string
    {
        return 'media/variants/'.$this->uuid.'-'.$variant.'.jpg';
    }

    /**
     * Public HTTPS URL that Meta's servers download the file from.
     * Unguessable (random UUID); no login required because Meta fetches it.
     */
    public function publicUrl(?string $variant = null): string
    {
        return route('media.public', ['uuid' => $this->uuid, 'file' => ($variant ? $variant.'.jpg' : 'file.'.$this->extension())]);
    }

    public function ratio(): ?float
    {
        return $this->width && $this->height ? $this->width / $this->height : null;
    }

    public function humanSize(): string
    {
        return $this->size >= 1048576 ? number_format($this->size / 1048576, 1).' MB' : number_format($this->size / 1024).' KB';
    }

    /** Media used by a post that is still going to be published. */
    public function isInUse(): bool
    {
        return $this->posts()->whereIn('status', ['scheduled', 'publishing'])->exists();
    }
}

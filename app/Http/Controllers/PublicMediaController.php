<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves media to Meta's servers, which download photos and videos from a
 * public URL when publishing. The UUID is random, so files can't be listed
 * or guessed. Supports HTTP Range requests (needed for video).
 */
class PublicMediaController extends Controller
{
    public function __invoke(string $uuid, string $file): BinaryFileResponse
    {
        $media = Media::withoutGlobalScopes()->where('uuid', $uuid)->firstOrFail();
        $disk = Storage::disk('local');

        $path = $file === 'ig.jpg' ? $media->variantPath('ig') : $media->path;
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $file === 'ig.jpg' ? 'image/jpeg' : $media->mime,
            'Cache-Control' => 'public, max-age=3600',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}

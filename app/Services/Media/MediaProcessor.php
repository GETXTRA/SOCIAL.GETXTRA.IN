<?php

namespace App\Services\Media;

use App\Models\Media;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores uploads in storage/app/media. Images are converted to JPEG (the only
 * format Instagram accepts), auto-rotated from EXIF and resized to at most
 * 1440px wide. Videos are stored unchanged; shared hosting has no ffmpeg.
 */
class MediaProcessor
{
    public const MAX_WIDTH = 1440;

    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public const VIDEO_MIMES = ['video/mp4', 'video/quicktime'];

    /** Instagram feed aspect ratio limits (width / height). */
    public const IG_MIN_RATIO = 4 / 5;

    public const IG_MAX_RATIO = 1.91;

    public function store(UploadedFile $file, int $workspaceId): Media
    {
        $mime = $file->getMimeType();

        return in_array($mime, self::IMAGE_MIMES, true)
            ? $this->storeImage($file, $workspaceId)
            : $this->storeVideo($file, $workspaceId, $mime);
    }

    private function storeImage(UploadedFile $file, int $workspaceId): Media
    {
        $image = $this->load($file->getRealPath(), $file->getMimeType());
        $image = $this->orient($image, $file->getRealPath(), $file->getMimeType());

        if (imagesx($image) > self::MAX_WIDTH) {
            $image = imagescale($image, self::MAX_WIDTH, -1, IMG_BICUBIC) ?: $image;
        }

        $path = 'media/'.$workspaceId.'/'.Str::uuid().'.jpg';
        $this->saveJpeg($image, $path);

        return Media::create([
            'workspace_id' => $workspaceId,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime' => 'image/jpeg',
            'type' => 'image',
            'size' => Storage::disk('local')->size($path),
            'width' => imagesx($image),
            'height' => imagesy($image),
        ]);
    }

    private function storeVideo(UploadedFile $file, int $workspaceId, string $mime): Media
    {
        $extension = $mime === 'video/quicktime' ? 'mov' : 'mp4';
        $path = $file->storeAs('media/'.$workspaceId, Str::uuid().'.'.$extension, 'local');

        return Media::create([
            'workspace_id' => $workspaceId,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime' => $mime,
            'type' => 'video',
            'size' => $file->getSize(),
        ]);
    }

    /**
     * Instagram rejects feed images outside 4:5 … 1.91:1. Pad such images
     * with white (nothing is cropped) and return the variant name to use,
     * or null when the original fits.
     */
    public function instagramFeedVariant(Media $media): ?string
    {
        $ratio = $media->ratio();

        if (! $media->isImage() || $ratio === null || ($ratio >= self::IG_MIN_RATIO - 0.005 && $ratio <= self::IG_MAX_RATIO + 0.005)) {
            return null;
        }

        $disk = Storage::disk('local');
        $variant = $media->variantPath('ig');

        if (! $disk->exists($variant)) {
            $source = $this->load($disk->path($media->path), 'image/jpeg');
            [$w, $h] = [imagesx($source), imagesy($source)];

            [$cw, $ch] = $ratio < self::IG_MIN_RATIO
                ? [(int) ceil($h * self::IG_MIN_RATIO), $h]     // too tall: widen
                : [$w, (int) ceil($w / self::IG_MAX_RATIO)];    // too wide: heighten

            $canvas = imagecreatetruecolor($cw, $ch);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopy($canvas, $source, intdiv($cw - $w, 2), intdiv($ch - $h, 2), 0, 0, $w, $h);
            $this->saveJpeg($canvas, $variant);
        }

        return 'ig';
    }

    private function load(string $path, string $mime): GdImage
    {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw new RuntimeException(__('This image could not be read.'));
        }

        // Flatten transparency onto white (JPEG has no alpha).
        $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        return $flat;
    }

    private function orient(GdImage $image, string $path, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    private function saveJpeg(GdImage $image, string $path): void
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(dirname($path));

        if (! imagejpeg($image, $disk->path($path), 90)) {
            throw new RuntimeException(__('Could not save the image.'));
        }
    }
}

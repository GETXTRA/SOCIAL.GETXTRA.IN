<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Services\Media\MediaProcessor;
use App\Support\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MediaController extends Controller
{
    public const MAX_IMAGE_KB = 20 * 1024;

    public const MAX_VIDEO_KB = 500 * 1024;

    public function index(Request $request): View|JsonResponse
    {
        $query = Media::latest()->when(in_array($request->query('type'), ['image', 'video'], true), fn ($q) => $q->where('type', $request->query('type')));

        if ($request->wantsJson()) {
            return response()->json($query->limit(200)->get()->map(fn (Media $m) => self::toJson($m)));
        }

        return view('media.index', [
            'media' => $query->paginate(48)->withQueryString(),
            'uploadLimit' => ini_get('upload_max_filesize'),
        ]);
    }

    public function store(Request $request, MediaProcessor $processor, CurrentWorkspace $current): JsonResponse|RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'mimetypes:'.implode(',', array_merge(MediaProcessor::IMAGE_MIMES, MediaProcessor::VIDEO_MIMES))],
        ], [
            'files.*.mimetypes' => __('Only JPG, PNG, WebP images and MP4/MOV videos are supported.'),
        ]);

        $created = [];
        $errors = [];

        foreach ($request->file('files') as $file) {
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
            $limit = $isVideo ? self::MAX_VIDEO_KB : self::MAX_IMAGE_KB;

            if ($file->getSize() > $limit * 1024) {
                $errors[] = __(':name is larger than :mb MB.', ['name' => $file->getClientOriginalName(), 'mb' => $limit / 1024]);

                continue;
            }

            try {
                $created[] = $processor->store($file, $current->id());
            } catch (Throwable $e) {
                report($e);
                $errors[] = $file->getClientOriginalName().': '.$e->getMessage();
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'media' => collect($created)->map(fn (Media $m) => self::toJson($m)),
                'errors' => $errors,
            ], $created ? 201 : 422);
        }

        $redirect = back();

        return $errors ? $redirect->withErrors($errors) : $redirect->with('status', trans_choice('{1} Uploaded :count file.|[2,*] Uploaded :count files.', count($created), ['count' => count($created)]));
    }

    public function destroy(Request $request, Media $media): JsonResponse|RedirectResponse
    {
        if ($media->isInUse()) {
            $message = __('This file is used by a scheduled post. Remove it from the post first.');

            return $request->wantsJson() ? response()->json(['message' => $message], 422) : back()->withErrors(['media' => $message]);
        }

        $media->delete();

        return $request->wantsJson() ? response()->json(['ok' => true]) : back()->with('status', __('File deleted.'));
    }

    /**
     * Thumbnails/previews for the logged-in owner.
     */
    public function preview(Media $media): BinaryFileResponse
    {
        return response()->file(Storage::disk('local')->path($media->path), ['Content-Type' => $media->mime, 'Cache-Control' => 'private, max-age=86400']);
    }

    public static function toJson(Media $m): array
    {
        return [
            'id' => $m->id,
            'type' => $m->type,
            'name' => $m->original_name,
            'url' => route('media.preview', $m),
            'width' => $m->width,
            'height' => $m->height,
            'size' => $m->humanSize(),
        ];
    }
}

<?php

namespace App\Services\Publishing;

use App\Models\Media;
use App\Models\Post;
use App\Models\PostTarget;
use App\Services\Meta\Graph;
use App\Services\Meta\GraphException;

/**
 * Facebook Page publishing: text/link posts, photos, multi-photo posts,
 * videos, Reels and Stories. Meta downloads media from our public URLs.
 */
class FacebookPublisher
{
    public function __construct(private readonly Graph $graph) {}

    public function publish(PostTarget $target): PublishResult
    {
        $page = $target->account->external_id;
        $token = $target->account->access_token;
        $post = $target->post;
        $media = $post->media()->withoutGlobalScopes()->get();
        $message = (string) $post->caption;

        $id = match (true) {
            $post->kind === 'reel' => $this->reel($page, $token, $media->first(), $message),
            $post->kind === 'story' => $this->story($page, $token, $media->first()),
            $media->isEmpty() => $this->graph->post($page.'/feed', array_filter(['message' => $message, 'link' => $post->link]), $token)['id'],
            $media->first()->isVideo() => $this->graph->post($page.'/videos', ['file_url' => $media->first()->publicUrl(), 'description' => $message], $token)['id'],
            $media->count() === 1 => $this->photo($page, $token, $media->first(), $message),
            default => $this->album($page, $token, $media, $message),
        };

        return PublishResult::published((string) $id);
    }

    public function permalink(string $postId, string $token): ?string
    {
        return rescue(fn () => $this->graph->get($postId, ['fields' => 'permalink_url'], $token)['permalink_url'] ?? null, null, false);
    }

    public function comment(string $postId, string $message, string $token): void
    {
        $this->graph->post($postId.'/comments', ['message' => $message], $token);
    }

    private function photo(string $page, string $token, Media $media, string $message): string
    {
        $result = $this->graph->post($page.'/photos', ['url' => $media->publicUrl(), 'message' => $message], $token);

        return (string) ($result['post_id'] ?? $result['id']);
    }

    private function album(string $page, string $token, $media, string $message): string
    {
        $attached = [];

        foreach ($media as $i => $item) {
            $photo = $this->graph->post($page.'/photos', ['url' => $item->publicUrl(), 'published' => 'false'], $token);
            $attached["attached_media[$i]"] = json_encode(['media_fbid' => $photo['id']]);
        }

        return (string) $this->graph->post($page.'/feed', ['message' => $message] + $attached, $token)['id'];
    }

    private function reel(string $page, string $token, Media $video, string $description): string
    {
        $start = $this->graph->post($page.'/video_reels', ['upload_phase' => 'start'], $token);
        $this->graph->ruploadFromUrl((string) $start['video_id'], $video->publicUrl(), $token);

        $finish = $this->graph->post($page.'/video_reels', [
            'upload_phase' => 'finish',
            'video_id' => $start['video_id'],
            'video_state' => 'PUBLISHED',
            'description' => $description,
        ], $token);

        if (! ($finish['success'] ?? false)) {
            throw new GraphException(__('Facebook did not accept the Reel.'));
        }

        return (string) ($finish['post_id'] ?? $start['video_id']);
    }

    private function story(string $page, string $token, Media $media): string
    {
        if ($media->isImage()) {
            $photo = $this->graph->post($page.'/photos', ['url' => $media->publicUrl(), 'published' => 'false'], $token);
            $result = $this->graph->post($page.'/photo_stories', ['photo_id' => $photo['id']], $token);
        } else {
            $start = $this->graph->post($page.'/video_stories', ['upload_phase' => 'start'], $token);
            $this->graph->ruploadFromUrl((string) $start['video_id'], $media->publicUrl(), $token);
            $result = $this->graph->post($page.'/video_stories', ['upload_phase' => 'finish', 'video_id' => $start['video_id']], $token);
        }

        if (! ($result['success'] ?? false)) {
            throw new GraphException(__('Facebook did not accept the Story.'));
        }

        return (string) ($result['post_id'] ?? $photo['id'] ?? $start['video_id']);
    }
}

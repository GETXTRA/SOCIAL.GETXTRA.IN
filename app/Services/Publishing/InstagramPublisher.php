<?php

namespace App\Services\Publishing;

use App\Models\Media;
use App\Models\Post;
use App\Models\PostTarget;
use App\Services\Media\MediaProcessor;
use App\Services\Meta\Graph;
use App\Services\Meta\GraphException;

/**
 * Instagram Content Publishing API: create a media container, wait until
 * Meta has fetched and processed it, then publish it.
 */
class InstagramPublisher
{
    public function __construct(private readonly Graph $graph, private readonly MediaProcessor $processor) {}

    public function publish(PostTarget $target): PublishResult
    {
        $account = $target->account;
        $post = $target->post;
        $token = $account->access_token;

        $containerId = $target->container_id ?? $this->createContainer($account->external_id, $post, $token);

        $status = $this->graph->get($containerId, ['fields' => 'status_code,status'], $token);

        switch ($status['status_code'] ?? 'IN_PROGRESS') {
            case 'FINISHED':
                $published = $this->graph->post($account->external_id.'/media_publish', ['creation_id' => $containerId], $token);

                return PublishResult::published((string) $published['id']);

            case 'PUBLISHED':
                // Already published by an earlier attempt that lost its response.
                return PublishResult::published($target->remote_id ?? $containerId);

            case 'ERROR':
            case 'EXPIRED':
                throw new GraphException(__('Instagram could not process the media: :status', ['status' => $status['status'] ?? $status['status_code']]));

            default:
                return PublishResult::processing($containerId, 30);
        }
    }

    public function permalink(string $mediaId, string $token): ?string
    {
        return rescue(fn () => $this->graph->get($mediaId, ['fields' => 'permalink'], $token)['permalink'] ?? null, null, false);
    }

    public function comment(string $mediaId, string $message, string $token): void
    {
        $this->graph->post($mediaId.'/comments', ['message' => $message], $token);
    }

    private function createContainer(string $igUserId, Post $post, string $token): string
    {
        $media = $post->media()->withoutGlobalScopes()->get();
        $caption = (string) $post->caption;

        if ($post->kind === 'story') {
            return $this->container($igUserId, $token, array_merge($this->source($media->first(), false), ['media_type' => 'STORIES']));
        }

        if ($post->kind === 'reel' || ($media->count() === 1 && $media->first()->isVideo())) {
            return $this->container($igUserId, $token, [
                'media_type' => 'REELS',
                'video_url' => $media->first()->publicUrl(),
                'caption' => $caption,
                'share_to_feed' => 'true',
            ]);
        }

        if ($media->count() === 1) {
            return $this->container($igUserId, $token, $this->source($media->first(), true) + ['caption' => $caption]);
        }

        $children = $media->map(fn (Media $item) => $this->container(
            $igUserId,
            $token,
            $this->source($item, true) + ['is_carousel_item' => 'true'],
        ))->all();

        return $this->container($igUserId, $token, [
            'media_type' => 'CAROUSEL',
            'children' => implode(',', $children),
            'caption' => $caption,
        ]);
    }

    private function source(Media $media, bool $feed): array
    {
        if ($media->isVideo()) {
            return ['media_type' => 'VIDEO', 'video_url' => $media->publicUrl()];
        }

        $variant = $feed ? $this->processor->instagramFeedVariant($media) : null;

        return ['image_url' => $media->publicUrl($variant)];
    }

    private function container(string $igUserId, string $token, array $params): string
    {
        return (string) $this->graph->post($igUserId.'/media', $params, $token)['id'];
    }
}

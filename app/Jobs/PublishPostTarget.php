<?php

namespace App\Jobs;

use App\Models\PostTarget;
use App\Notifications\SystemNotification;
use App\Services\Meta\GraphException;
use App\Services\Publishing\FacebookPublisher;
use App\Services\Publishing\InstagramPublisher;
use App\Services\Publishing\PostScheduler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Publishes one post to one account. Re-queues itself while Meta processes
 * a video, and retries temporary errors (rate limits, outages) with backoff.
 */
class PublishPostTarget implements ShouldQueue
{
    use Queueable;

    /** Error retries before giving up. */
    public const MAX_ATTEMPTS = 3;

    /** How long Meta may take to process media before we give up. */
    public const MAX_PROCESSING_MINUTES = 45;

    public int $tries = 0; // unlimited releases; limits are enforced below

    public int $timeout = 300;

    public function __construct(public int $targetId) {}

    public function handle(InstagramPublisher $instagram, FacebookPublisher $facebook, PostScheduler $scheduler): void
    {
        $target = PostTarget::with(['post', 'account'])->find($this->targetId);

        if (! $target || $target->isFinal() || ! $target->post || ! $target->account) {
            return;
        }

        if (! $target->account->isActive()) {
            $this->fail($target, $scheduler, __('Reconnect :account on the Accounts page, then retry.', ['account' => $target->account->displayName()]));

            return;
        }

        $target->forceFill(['status' => 'processing', 'processing_since' => $target->processing_since ?? now()])->save();
        $publisher = $target->account->isInstagram() ? $instagram : $facebook;

        try {
            $result = $publisher->publish($target);
        } catch (GraphException $e) {
            $this->handleError($target, $scheduler, $e);

            return;
        } catch (Throwable $e) {
            report($e);
            $this->fail($target, $scheduler, $e->getMessage());

            return;
        }

        if (! $result->done) {
            if ($target->processing_since->lt(now()->subMinutes(self::MAX_PROCESSING_MINUTES))) {
                $this->fail($target, $scheduler, __('Meta was still processing the media after :min minutes.', ['min' => self::MAX_PROCESSING_MINUTES]));

                return;
            }

            $target->forceFill(['container_id' => $result->containerId])->save();
            $this->again($result->retryAfter);

            return;
        }

        $token = $target->account->access_token;
        $target->forceFill([
            'status' => 'published',
            'remote_id' => $result->remoteId,
            'permalink' => $publisher->permalink($result->remoteId, $token),
            'error' => null,
            'published_at' => now(),
        ])->save();

        if (filled($target->post->first_comment) && $target->post->kind !== 'story') {
            try {
                $publisher->comment($result->remoteId, $target->post->first_comment, $token);
            } catch (GraphException $e) {
                // The post itself is live; record the comment problem only.
                $target->forceFill(['error' => __('Published, but the first comment failed: :error', ['error' => $e->getMessage()])])->save();
            }
        }

        $scheduler->targetFinished($target);
    }

    private function handleError(PostTarget $target, PostScheduler $scheduler, GraphException $e): void
    {
        if ($e->isAuthError()) {
            $target->account->markNeedsReconnect($e->getMessage());
            $this->fail($target, $scheduler, __('Meta rejected the access token. Reconnect :account and retry.', ['account' => $target->account->displayName()]));

            return;
        }

        if ($e->isTransient() && $target->attempts + 1 < self::MAX_ATTEMPTS) {
            $target->forceFill(['attempts' => $target->attempts + 1, 'error' => $e->getMessage()])->save();
            $this->again(120 * ($target->attempts));

            return;
        }

        $this->fail($target, $scheduler, $e->getMessage());
    }

    private function fail(PostTarget $target, PostScheduler $scheduler, string $error): void
    {
        $target->forceFill(['status' => 'failed', 'error' => $error, 'attempts' => $target->attempts + 1])->save();

        $owner = $target->post->workspaceModel?->owner;
        $owner?->notify(new SystemNotification(
            __('Post failed on :account', ['account' => $target->account?->displayName() ?? 'account']),
            $error,
            route('posts.show', $target->post_id),
        ));

        $scheduler->targetFinished($target);
    }

    /** Re-queue this job (no-op when run outside a queue, e.g. in tests). */
    private function again(int $seconds): void
    {
        if ($this->job) {
            $this->release(max(10, $seconds));
        }
    }
}

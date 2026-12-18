<?php

namespace App\Services\Publishing;

use App\Jobs\PublishPostTarget;
use App\Models\Post;
use App\Models\PostTarget;
use Illuminate\Support\Facades\DB;

class PostScheduler
{
    /**
     * Start publishing posts whose time has come. Called every minute by cron.
     *
     * @return int number of posts started
     */
    public function dispatchDue(): int
    {
        $started = 0;

        Post::withoutGlobalScopes()
            ->where('status', 'scheduled')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->limit(50)
            ->get()
            ->each(function (Post $post) use (&$started) {
                if ($this->start($post)) {
                    $started++;
                }
            });

        return $started;
    }

    /**
     * Move a post to "publishing" and queue a job per account. The status
     * check-and-set is atomic, so overlapping cron runs can't double-post.
     */
    public function start(Post $post): bool
    {
        $claimed = Post::withoutGlobalScopes()
            ->whereKey($post->id)
            ->where('status', 'scheduled')
            ->update(['status' => 'publishing', 'updated_at' => now()]);

        if (! $claimed) {
            return false;
        }

        $post->targets()->where('status', 'pending')->pluck('id')
            ->each(fn (int $id) => PublishPostTarget::dispatch($id));

        $post->refresh()->refreshStatus();

        return true;
    }

    public function targetFinished(PostTarget $target): void
    {
        $post = $target->post()->first();

        if (! $post) {
            return;
        }

        $before = $post->status;
        $post->refreshStatus();

        if ($before === 'publishing' && $post->status !== 'publishing') {
            $this->scheduleNextOccurrence($post);
        }
    }

    /**
     * Retry the failed accounts of a post.
     */
    public function retry(Post $post): int
    {
        $ids = $post->targets()->where('status', 'failed')->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        PostTarget::whereIn('id', $ids)->update([
            'status' => 'pending', 'error' => null, 'container_id' => null,
            'attempts' => 0, 'processing_since' => null, 'updated_at' => now(),
        ]);

        $post->forceFill(['status' => 'publishing'])->save();
        $ids->each(fn (int $id) => PublishPostTarget::dispatch($id));

        return $ids->count();
    }

    /**
     * Recurring posts: after one run finishes, create the next one.
     */
    private function scheduleNextOccurrence(Post $post): void
    {
        $next = $post->nextOccurrence();

        if ($next === null) {
            return;
        }

        DB::transaction(function () use ($post, $next) {
            $copy = $post->replicate(['status', 'published_at', 'scheduled_at']);
            $copy->forceFill([
                'workspace_id' => $post->workspace_id,
                'parent_id' => $post->parent_id ?? $post->id,
                'status' => 'scheduled',
                'scheduled_at' => $next,
                'published_at' => null,
            ])->save();

            $copy->media()->sync(
                $post->media()->withoutGlobalScopes()->get()->mapWithKeys(fn ($m) => [$m->id => ['position' => $m->pivot->position]])->all()
            );

            foreach ($post->targets as $target) {
                $copy->targets()->create(['social_account_id' => $target->social_account_id]);
            }
        });
    }
}

<?php

namespace Tests\Feature;

use App\Jobs\PublishPostTarget;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostTarget;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Media\MediaProcessor;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeGraph;
use Tests\TestCase;

class PublishingTest extends TestCase
{
    use RefreshDatabase;

    private FakeGraph $graph;

    private User $user;

    private Workspace $workspace;

    private SocialAccount $facebook;

    private SocialAccount $instagram;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(Settings::class)->setMany(['meta.app_id' => '111', 'meta.app_secret' => 'secret'], ['meta.app_secret']);
        $this->graph = FakeGraph::install();

        [$this->user, $this->workspace] = $this->ownerWithWorkspace();
        $this->workspace->update(['timezone' => 'Asia/Kolkata']);

        $this->facebook = SocialAccount::withoutGlobalScopes()->create([
            'workspace_id' => $this->workspace->id, 'platform' => 'facebook', 'external_id' => 'page1',
            'page_id' => 'page1', 'name' => 'Asha Sweets', 'access_token' => 'ptok',
        ]);
        $this->instagram = SocialAccount::withoutGlobalScopes()->create([
            'workspace_id' => $this->workspace->id, 'platform' => 'instagram', 'external_id' => 'ig1',
            'page_id' => 'page1', 'name' => 'Asha', 'username' => 'ashasweets', 'access_token' => 'ptok',
        ]);
    }

    private function image(string $name = 'a.jpg', int $w = 1080, int $h = 1080): Media
    {
        return app(MediaProcessor::class)->store(UploadedFile::fake()->image($name, $w, $h), $this->workspace->id);
    }

    private function video(string $name = 'v.mp4'): Media
    {
        return app(MediaProcessor::class)->store(UploadedFile::fake()->create($name, 500, 'video/mp4'), $this->workspace->id);
    }

    /** Create a post through the composer and return it. */
    private function compose(array $data): Post
    {
        $this->actingAs($this->user)->post(route('posts.store'), $data + [
            'action' => 'schedule', 'kind' => 'post', 'recurrence' => 'none',
            'scheduled_at' => now('Asia/Kolkata')->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        return Post::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function publishTarget(PostTarget|int $target): PostTarget
    {
        $id = $target instanceof PostTarget ? $target->id : $target;
        app()->call([new PublishPostTarget($id), 'handle']);

        return PostTarget::findOrFail($id);
    }

    private function target(Post $post, SocialAccount $account): PostTarget
    {
        return PostTarget::where('post_id', $post->id)->where('social_account_id', $account->id)->firstOrFail();
    }

    // ---------------------------------------------------------------- composer

    public function test_schedule_stores_utc_from_workspace_time_zone(): void
    {
        $post = $this->compose([
            'accounts' => [$this->facebook->id], 'caption' => 'Hello', 'scheduled_at' => '2030-01-15T18:30',
        ]);

        $this->assertSame('scheduled', $post->status);
        $this->assertSame('2030-01-15 13:00:00', $post->scheduled_at->utc()->format('Y-m-d H:i:s')); // IST is UTC+5:30
        $this->assertSame(1, $post->targets()->count());
    }

    public function test_platform_rules_are_enforced(): void
    {
        $video = $this->video();
        $image = $this->image();
        $base = ['action' => 'schedule', 'recurrence' => 'none', 'scheduled_at' => now('Asia/Kolkata')->addHour()->format('Y-m-d\TH:i')];

        $cases = [
            [['kind' => 'post', 'accounts' => [$this->instagram->id], 'caption' => 'text only'], 'Instagram posts need at least one photo or video.'],
            [['kind' => 'reel', 'accounts' => [$this->facebook->id], 'media' => [$image->id]], 'A Reel needs exactly one video.'],
            [['kind' => 'story', 'accounts' => [$this->facebook->id], 'media' => [$image->id, $video->id]], 'A Story needs exactly one photo or video.'],
            [['kind' => 'post', 'accounts' => [$this->facebook->id], 'media' => [$image->id, $video->id]], 'Facebook posts can have several photos or one video, not both.'],
            [['kind' => 'post', 'accounts' => [$this->instagram->id], 'media' => [$image->id], 'caption' => str_repeat('#tag ', 31)], 'Instagram allows at most 30 hashtags.'],
            [['kind' => 'post', 'accounts' => [], 'caption' => 'x'], 'Choose at least one account.'],
        ];

        foreach ($cases as [$data, $message]) {
            $this->actingAs($this->user)->post(route('posts.store'), $base + $data)->assertSessionHasErrors();
            $this->assertStringContainsString($message, implode(' ', session('errors')->all()), json_encode($data));
        }

        $this->actingAs($this->user)->post(route('posts.store'), array_merge($base, ['kind' => 'post', 'accounts' => [$this->facebook->id], 'caption' => 'x', 'scheduled_at' => '2020-01-01T10:00']))
            ->assertSessionHasErrors('scheduled_at');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_drafts_skip_validation_and_reconnect_is_required(): void
    {
        $this->actingAs($this->user)->post(route('posts.store'), ['action' => 'draft', 'kind' => 'reel', 'recurrence' => 'none', 'caption' => 'idea'])
            ->assertRedirect(route('posts.index', ['status' => 'draft']));
        $this->assertSame('draft', Post::first()->status);

        $this->instagram->markNeedsReconnect('expired');
        $this->actingAs($this->user)->post(route('posts.store'), [
            'action' => 'now', 'kind' => 'post', 'recurrence' => 'none', 'accounts' => [$this->instagram->id], 'media' => [$this->image()->id],
        ])->assertSessionHasErrors('accounts');
    }

    public function test_cannot_use_other_workspaces_accounts_or_media(): void
    {
        [, $other] = $this->ownerWithWorkspace();
        $foreign = SocialAccount::withoutGlobalScopes()->create(['workspace_id' => $other->id, 'platform' => 'facebook', 'external_id' => 'x', 'name' => 'X', 'access_token' => 't']);

        $this->actingAs($this->user)->post(route('posts.store'), [
            'action' => 'schedule', 'kind' => 'post', 'recurrence' => 'none', 'caption' => 'x',
            'accounts' => [$foreign->id], 'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('accounts.0');
    }

    // ---------------------------------------------------------------- scheduler

    public function test_due_posts_are_claimed_once_and_queued_per_account(): void
    {
        Queue::fake();
        $post = $this->compose(['accounts' => [$this->facebook->id, $this->instagram->id], 'media' => [$this->image()->id], 'caption' => 'Hi']);

        $this->artisan('socialxtra:publish-due')->assertSuccessful();
        Queue::assertNothingPushed(); // not due yet

        $this->travel(2)->hours();
        $this->artisan('socialxtra:publish-due')->assertSuccessful();
        $this->artisan('socialxtra:publish-due')->assertSuccessful();

        Queue::assertPushed(PublishPostTarget::class, 2);
        $this->assertSame('publishing', $post->fresh()->status);
    }

    // ---------------------------------------------------------------- Facebook

    public function test_facebook_text_photo_album_and_video(): void
    {
        Queue::fake();
        $this->graph->on('POST', 'page1/feed', ['id' => 'page1_post'])
            ->on('POST', 'page1/photos', fn ($r) => str_contains($r->body(), 'published=false') ? ['id' => 'photo'.mt_rand()] : ['id' => 'ph1', 'post_id' => 'page1_photo'])
            ->on('POST', 'page1/videos', ['id' => 'vid1'])
            ->on('GET', 'page1_post', ['permalink_url' => 'https://facebook.com/p/1'])
            ->on('GET', 'page1_photo', ['permalink_url' => 'https://facebook.com/p/2'])
            ->on('GET', 'vid1', ['permalink_url' => 'https://facebook.com/v/1']);

        $text = $this->compose(['accounts' => [$this->facebook->id], 'caption' => 'Sale today!', 'link' => 'https://example.in']);
        $t = $this->publishTarget($this->target($text, $this->facebook));
        $this->assertSame(['published', 'page1_post', 'https://facebook.com/p/1'], [$t->status, $t->remote_id, $t->permalink]);
        $this->assertSame('https://example.in', $this->graph->sent('POST', 'page1/feed')[0]['data']['link']);
        $this->assertSame('ptok', $this->graph->sent('POST', 'page1/feed')[0]['data']['access_token']);
        $this->assertSame('published', $text->fresh()->status);

        $photo = $this->compose(['accounts' => [$this->facebook->id], 'caption' => 'One', 'media' => [$this->image()->id]]);
        $this->assertSame('page1_photo', $this->publishTarget($this->target($photo, $this->facebook))->remote_id);
        $this->assertStringContainsString('/m/', $this->graph->sent('POST', 'page1/photos')[0]['data']['url']);

        $album = $this->compose(['accounts' => [$this->facebook->id], 'caption' => 'Three', 'media' => [$this->image('1.jpg')->id, $this->image('2.jpg')->id, $this->image('3.jpg')->id]]);
        $this->publishTarget($this->target($album, $this->facebook));
        $feed = $this->graph->sent('POST', 'page1/feed')[1]['data'];
        $this->assertCount(3, $feed['attached_media']);
        $this->assertArrayHasKey('media_fbid', json_decode($feed['attached_media'][0], true));

        $video = $this->compose(['accounts' => [$this->facebook->id], 'caption' => 'Clip', 'media' => [$this->video()->id]]);
        $this->assertSame('vid1', $this->publishTarget($this->target($video, $this->facebook))->remote_id);
        $this->assertStringEndsWith('/file.mp4', $this->graph->sent('POST', 'page1/videos')[0]['data']['file_url']);
    }

    public function test_facebook_reel_uses_three_step_upload(): void
    {
        Queue::fake();
        $this->graph->queue('POST', 'page1/video_reels', [['video_id' => 'r1', 'upload_url' => 'https://rupload.facebook.com/video-upload/v23.0/r1'], ['success' => true, 'post_id' => 'reelpost']])
            ->on('POST', 'rupload/r1', ['success' => true])
            ->on('GET', 'reelpost', ['permalink_url' => 'https://facebook.com/reel/1']);

        $video = $this->video();
        $post = $this->compose(['kind' => 'reel', 'accounts' => [$this->facebook->id], 'caption' => 'Reel!', 'media' => [$video->id]]);
        $t = $this->publishTarget($this->target($post, $this->facebook));

        $this->assertSame('published', $t->status);
        $rupload = $this->graph->sent('POST', 'rupload/r1')[0]['headers'];
        $this->assertSame(['OAuth ptok'], $rupload['Authorization']);
        $this->assertSame([$video->publicUrl()], $rupload['file_url']);
        $finish = $this->graph->sent('POST', 'page1/video_reels')[1]['data'];
        $this->assertSame(['finish', 'PUBLISHED', 'Reel!'], [$finish['upload_phase'], $finish['video_state'], $finish['description']]);
    }

    public function test_facebook_photo_story(): void
    {
        Queue::fake();
        $this->graph->on('POST', 'page1/photos', ['id' => 'ph9'])->on('POST', 'page1/photo_stories', ['success' => true, 'post_id' => 'story1']);

        $post = $this->compose(['kind' => 'story', 'accounts' => [$this->facebook->id], 'media' => [$this->image()->id]]);

        $this->assertSame('story1', $this->publishTarget($this->target($post, $this->facebook))->remote_id);
        $this->assertSame('false', $this->graph->sent('POST', 'page1/photos')[0]['data']['published']);
    }

    // ---------------------------------------------------------------- Instagram

    public function test_instagram_single_image_with_first_comment(): void
    {
        Queue::fake();
        $this->graph->on('POST', 'ig1/media', ['id' => 'c1'])
            ->on('GET', 'c1', ['status_code' => 'FINISHED'])
            ->on('POST', 'ig1/media_publish', ['id' => 'igm1'])
            ->on('GET', 'igm1', ['permalink' => 'https://instagram.com/p/abc'])
            ->on('POST', 'igm1/comments', ['id' => 'cm1']);

        $post = $this->compose(['accounts' => [$this->instagram->id], 'caption' => 'Ghewar is back', 'first_comment' => '#jaipur #sweets', 'media' => [$this->image()->id]]);
        $t = $this->publishTarget($this->target($post, $this->instagram));

        $this->assertSame(['published', 'igm1', 'https://instagram.com/p/abc'], [$t->status, $t->remote_id, $t->permalink]);
        $container = $this->graph->sent('POST', 'ig1/media')[0]['data'];
        $this->assertSame('Ghewar is back', $container['caption']);
        $this->assertStringEndsWith('/file.jpg', $container['image_url']);
        $this->assertSame('c1', $this->graph->sent('POST', 'ig1/media_publish')[0]['data']['creation_id']);
        $this->assertSame('#jaipur #sweets', $this->graph->sent('POST', 'igm1/comments')[0]['data']['message']);
    }

    public function test_instagram_reel_waits_for_processing(): void
    {
        Queue::fake();
        $this->graph->on('POST', 'ig1/media', ['id' => 'c2'])
            ->queue('GET', 'c2', [['status_code' => 'IN_PROGRESS'], ['status_code' => 'IN_PROGRESS'], ['status_code' => 'FINISHED']])
            ->on('POST', 'ig1/media_publish', ['id' => 'igr1'])
            ->on('GET', 'igr1', ['permalink' => 'https://instagram.com/reel/x']);

        $post = $this->compose(['kind' => 'reel', 'accounts' => [$this->instagram->id], 'caption' => 'Reel', 'media' => [$this->video()->id]]);
        $target = $this->target($post, $this->instagram);

        $this->assertSame('processing', $this->publishTarget($target)->status);
        $this->assertSame('c2', $target->fresh()->container_id);
        $this->assertSame('processing', $this->publishTarget($target)->status);
        $this->assertSame('published', $this->publishTarget($target)->status);

        // Only one container was created across the three runs.
        $this->assertCount(1, $this->graph->sent('POST', 'ig1/media'));
        $this->assertSame(['REELS', 'true'], [$this->graph->sent('POST', 'ig1/media')[0]['data']['media_type'], $this->graph->sent('POST', 'ig1/media')[0]['data']['share_to_feed']]);
    }

    public function test_instagram_carousel_pads_tall_images(): void
    {
        Queue::fake();
        $n = 0;
        $this->graph->on('POST', 'ig1/media', function () use (&$n) {
            return ['id' => 'k'.(++$n)];
        })->on('GET', 'k3', ['status_code' => 'FINISHED'])->on('POST', 'ig1/media_publish', ['id' => 'car1'])->on('GET', 'car1', []);

        $tall = $this->image('tall.jpg', 900, 1600);
        $post = $this->compose(['accounts' => [$this->instagram->id], 'caption' => 'Two', 'media' => [$tall->id, $this->image('sq.jpg')->id]]);
        $this->publishTarget($this->target($post, $this->instagram));

        $calls = $this->graph->sent('POST', 'ig1/media');
        $this->assertSame('true', $calls[0]['data']['is_carousel_item']);
        $this->assertStringEndsWith('/ig.jpg', $calls[0]['data']['image_url']);   // padded variant
        $this->assertStringEndsWith('/file.jpg', $calls[1]['data']['image_url']);
        $this->assertSame(['CAROUSEL', 'k1,k2', 'Two'], [$calls[2]['data']['media_type'], $calls[2]['data']['children'], $calls[2]['data']['caption']]);
    }

    public function test_instagram_story_uses_original_image(): void
    {
        Queue::fake();
        $this->graph->on('POST', 'ig1/media', ['id' => 's1'])->on('GET', 's1', ['status_code' => 'FINISHED'])->on('POST', 'ig1/media_publish', ['id' => 'st1'])->on('GET', 'st1', []);

        $post = $this->compose(['kind' => 'story', 'accounts' => [$this->instagram->id], 'media' => [$this->image('t.jpg', 900, 1600)->id]]);
        $this->publishTarget($this->target($post, $this->instagram));

        $data = $this->graph->sent('POST', 'ig1/media')[0]['data'];
        $this->assertSame('STORIES', $data['media_type']);
        $this->assertStringEndsWith('/file.jpg', $data['image_url']);
    }

    // ---------------------------------------------------------------- errors

    public function test_transient_errors_retry_then_fail_and_notify(): void
    {
        Queue::fake();
        $this->graph->error('POST', 'page1/feed', 4, 'Application request limit reached', 400);

        $post = $this->compose(['accounts' => [$this->facebook->id], 'caption' => 'x']);
        $target = $this->target($post, $this->facebook);

        $this->assertSame(['processing', 1], [$this->publishTarget($target)->status, $target->fresh()->attempts]);
        $this->assertSame('processing', $this->publishTarget($target)->status);
        $final = $this->publishTarget($target);

        $this->assertSame('failed', $final->status);
        $this->assertStringContainsString('request limit', $final->error);
        $this->assertSame('failed', $post->fresh()->status);
        $this->assertSame(1, $this->user->fresh()->unreadNotifications()->count());
    }

    public function test_token_error_marks_account_for_reconnect(): void
    {
        Queue::fake();
        $this->graph->error('POST', 'ig1/media', 190, 'Error validating access token: Session has expired');

        $post = $this->compose(['accounts' => [$this->instagram->id], 'media' => [$this->image()->id]]);
        $t = $this->publishTarget($this->target($post, $this->instagram));

        $this->assertSame('failed', $t->status);
        $this->assertSame('needs_reconnect', $this->instagram->fresh()->status);
    }

    public function test_partial_failure_and_retry_only_failed_accounts(): void
    {
        Queue::fake();
        $this->graph->on('POST', 'page1/photos', ['id' => 'p', 'post_id' => 'page1_ok'])->on('GET', 'page1_ok', [])
            ->error('POST', 'ig1/media', 9004, 'Only photo or video can be accepted as media type.');

        $post = $this->compose(['accounts' => [$this->facebook->id, $this->instagram->id], 'media' => [$this->image()->id]]);
        $this->publishTarget($this->target($post, $this->facebook));
        $this->publishTarget($this->target($post, $this->instagram));
        $this->assertSame('partial', $post->fresh()->status);

        $this->actingAs($this->user)->post(route('posts.retry', $post))->assertSessionHas('status', 'Retrying 1 account.');
        Queue::assertPushed(PublishPostTarget::class, fn ($job) => $job->targetId === $this->target($post, $this->instagram)->id);
        $this->assertSame('publishing', $post->fresh()->status);
        $this->assertSame('published', $this->target($post, $this->facebook)->status);
    }

    public function test_publish_now_runs_immediately_and_recurring_posts_repeat(): void
    {
        $this->graph->on('POST', 'page1/feed', ['id' => 'page1_x'])->on('GET', 'page1_x', []);

        $this->actingAs($this->user)->post(route('posts.store'), [
            'action' => 'schedule', 'kind' => 'post', 'recurrence' => 'weekly', 'accounts' => [$this->facebook->id],
            'caption' => 'Weekly offer', 'scheduled_at' => '2030-01-07T10:00',
        ]);
        $post = Post::firstOrFail();

        $this->travelTo(Carbon::parse('2030-01-07 05:00', 'UTC')); // 10:30 IST
        $this->artisan('socialxtra:publish-due'); // sync queue publishes immediately

        $this->assertSame('published', $post->fresh()->status);
        $next = Post::where('parent_id', $post->id)->firstOrFail();
        $this->assertSame('scheduled', $next->status);
        $this->assertSame('2030-01-14 04:30', $next->scheduled_at->utc()->format('Y-m-d H:i'));
        $this->assertSame([$this->facebook->id], $next->targets()->pluck('social_account_id')->all());
    }

    // ---------------------------------------------------------------- calendar & pages

    public function test_calendar_and_drag_to_reschedule(): void
    {
        $post = $this->compose(['accounts' => [$this->facebook->id], 'caption' => 'Move me', 'scheduled_at' => '2030-03-10T18:45']);

        $this->actingAs($this->user)->get(route('calendar.index', ['month' => '2030-03']))->assertOk()->assertSee('Move me')->assertSee('18:45');

        $this->actingAs($this->user)->patchJson(route('calendar.reschedule', $post), ['date' => '2030-03-20'])->assertOk();
        $this->assertSame('2030-03-20 18:45', $post->fresh()->scheduled_at->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));

        $this->actingAs($this->user)->patchJson(route('calendar.reschedule', $post), ['date' => '2020-01-01'])->assertUnprocessable();

        $post->update(['status' => 'published']);
        $this->actingAs($this->user)->patchJson(route('calendar.reschedule', $post), ['date' => '2030-03-21'])->assertUnprocessable();
    }

    public function test_pages_render(): void
    {
        $post = $this->compose(['accounts' => [$this->facebook->id, $this->instagram->id], 'caption' => 'Visible', 'media' => [$this->image()->id]]);

        foreach ([route('posts.index'), route('posts.create'), route('posts.show', $post), route('posts.edit', $post), route('accounts.index'), route('media.index'), route('calendar.index'), route('dashboard')] as $url) {
            $this->actingAs($this->user)->get($url)->assertOk();
        }

        $this->actingAs($this->user)->get(route('posts.index', ['status' => 'scheduled']))->assertSee('Visible');
    }

    public function test_published_posts_are_read_only_and_duplicate_creates_draft(): void
    {
        $post = $this->compose(['accounts' => [$this->facebook->id], 'caption' => 'Done']);
        $post->update(['status' => 'published']);

        $this->actingAs($this->user)->get(route('posts.edit', $post))->assertRedirect(route('posts.show', $post));
        $this->actingAs($this->user)->put(route('posts.update', $post), ['action' => 'draft', 'kind' => 'post', 'recurrence' => 'none'])->assertForbidden();

        $this->actingAs($this->user)->post(route('posts.duplicate', $post))->assertRedirect();
        $copy = Post::latest('id')->first();
        $this->assertSame(['draft', 'Done', 1], [$copy->status, $copy->caption, $copy->targets()->count()]);
    }
}

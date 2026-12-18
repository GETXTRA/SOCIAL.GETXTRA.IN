<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Post;
use App\Services\Media\MediaProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_upload_converts_resizes_and_serves_publicly(): void
    {
        [$user, $workspace] = $this->ownerWithWorkspace();

        $response = $this->actingAs($user)->postJson(route('media.store'), [
            'files' => [UploadedFile::fake()->image('wide.png', 3000, 1500), UploadedFile::fake()->create('clip.mp4', 2048, 'video/mp4')],
        ])->assertCreated();

        $this->assertCount(2, $response->json('media'));

        $image = Media::where('type', 'image')->first();
        $this->assertSame('image/jpeg', $image->mime);
        $this->assertSame(1440, $image->width);
        $this->assertSame(720, $image->height);
        $this->assertSame($workspace->id, $image->workspace_id);
        Storage::disk('local')->assertExists($image->path);

        $video = Media::where('type', 'video')->first();
        $this->assertSame('mp4', $video->extension());

        // Meta fetches these without logging in.
        auth()->logout();
        $this->get($image->publicUrl())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get($video->publicUrl())->assertOk();
        $this->get(route('media.public', ['uuid' => '00000000-0000-4000-8000-000000000000', 'file' => 'file.jpg']))->assertNotFound();
    }

    public function test_rejects_unsupported_files(): void
    {
        [$user] = $this->ownerWithWorkspace();

        $this->actingAs($user)->postJson(route('media.store'), ['files' => [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')]])
            ->assertUnprocessable();
        $this->assertDatabaseCount('media', 0);
    }

    public function test_instagram_variant_pads_extreme_ratios(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->actingAs($user)->postJson(route('media.store'), ['files' => [
            UploadedFile::fake()->image('tall.jpg', 900, 1600),   // 9:16 – too tall for the feed
            UploadedFile::fake()->image('square.jpg', 1080, 1080),
        ]]);

        $processor = app(MediaProcessor::class);
        $tall = Media::where('original_name', 'tall.jpg')->first();
        $square = Media::where('original_name', 'square.jpg')->first();

        $this->assertNull($processor->instagramFeedVariant($square));
        $this->assertSame('ig', $processor->instagramFeedVariant($tall));

        [$w, $h] = getimagesize(Storage::disk('local')->path($tall->variantPath('ig')));
        $this->assertSame(1280, $w); // 1600 * 4/5
        $this->assertSame(1600, $h);
        $this->get($tall->publicUrl('ig'))->assertOk();
    }

    public function test_media_in_a_scheduled_post_cannot_be_deleted(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->actingAs($user)->postJson(route('media.store'), ['files' => [UploadedFile::fake()->image('a.jpg', 800, 800)]]);
        $media = Media::first();

        $post = Post::create(['workspace_id' => $media->workspace_id, 'kind' => 'post', 'status' => 'scheduled', 'scheduled_at' => now()->addDay()]);
        $post->media()->attach($media->id, ['position' => 0]);

        $this->actingAs($user)->deleteJson(route('media.destroy', $media))->assertUnprocessable();

        $post->update(['status' => 'published']);
        $this->actingAs($user)->deleteJson(route('media.destroy', $media))->assertOk();
        Storage::disk('local')->assertMissing($media->path);
    }

    public function test_media_of_another_workspace_is_not_accessible(): void
    {
        [$user] = $this->ownerWithWorkspace();
        [$other] = $this->ownerWithWorkspace();
        $this->actingAs($other)->postJson(route('media.store'), ['files' => [UploadedFile::fake()->image('x.jpg', 100, 100)]]);
        $media = Media::withoutGlobalScopes()->first();

        $this->actingAs($user)->get(route('media.preview', $media))->assertNotFound();
        $this->actingAs($user)->delete(route('media.destroy', $media))->assertNotFound();
        $this->assertModelExists($media);
    }

    public function test_library_page_and_json_listing(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->actingAs($user)->postJson(route('media.store'), ['files' => [UploadedFile::fake()->image('a.jpg', 100, 100)]]);

        $this->actingAs($user)->get(route('media.index'))->assertOk()->assertSee('a.jpg');
        $this->actingAs($user)->getJson(route('media.index'))->assertOk()->assertJsonPath('0.name', 'a.jpg');
    }
}

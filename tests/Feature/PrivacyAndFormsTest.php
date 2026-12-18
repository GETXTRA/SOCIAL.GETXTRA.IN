<?php

namespace Tests\Feature;

use App\Models\DataDeletionRequest;
use App\Notifications\SystemNotification;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Unit\MetaSignedRequestTest;

class PrivacyAndFormsTest extends TestCase
{
    use RefreshDatabase;

    public function test_meta_data_deletion_callback_with_valid_signature(): void
    {
        app(Settings::class)->set('meta.app_secret', 'app-secret', encrypted: true);
        $signed = MetaSignedRequestTest::sign(['algorithm' => 'HMAC-SHA256', 'user_id' => '987654321'], 'app-secret');

        $response = $this->post(route('meta.data-deletion'), ['signed_request' => $signed])
            ->assertOk()
            ->assertJsonStructure(['url', 'confirmation_code']);

        $deletion = DataDeletionRequest::firstOrFail();
        $this->assertSame('987654321', $deletion->meta_user_id);
        $this->assertSame($deletion->confirmation_code, $response->json('confirmation_code'));

        $this->get($response->json('url'))->assertOk()->assertSee($deletion->confirmation_code);
    }

    public function test_meta_data_deletion_callback_rejects_bad_signature(): void
    {
        app(Settings::class)->set('meta.app_secret', 'app-secret', encrypted: true);
        $signed = MetaSignedRequestTest::sign(['algorithm' => 'HMAC-SHA256', 'user_id' => '1'], 'wrong-secret');

        $this->post(route('meta.data-deletion'), ['signed_request' => $signed])->assertStatus(400);
        $this->assertDatabaseCount('data_deletion_requests', 0);
    }

    public function test_data_deletion_request_form(): void
    {
        $this->post(route('legal.data-deletion.submit'), ['email' => 'Someone@Example.in'])->assertRedirect();

        $this->assertDatabaseHas('data_deletion_requests', ['email' => 'someone@example.in', 'source' => 'email', 'status' => 'pending']);
        $this->get(route('legal.data-deletion.status', 'NOT-A-CODE'))->assertNotFound();
    }

    public function test_meta_required_pages_are_public(): void
    {
        $this->get(route('legal.privacy'))->assertOk()->assertSee('instagram_content_publish');
        $this->get(route('legal.terms'))->assertOk();
        $this->get(route('legal.data-deletion'))->assertOk();
    }

    public function test_in_app_notifications(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $user->notify(new SystemNotification('Hello', 'World'));

        $this->actingAs($user)->getJson(route('notifications.index'))->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('items.0.title', 'Hello');
        $this->actingAs($user)->postJson(route('notifications.read'))->assertOk();
        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }
}

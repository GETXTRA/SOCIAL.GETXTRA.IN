<?php

namespace Tests\Feature;

use App\Models\DataDeletionRequest;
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

    public function test_account_deletion_removes_user_and_owned_workspaces_only(): void
    {
        [$user, $own] = $this->ownerWithWorkspace();
        [, $other] = $this->ownerWithWorkspace();
        $other->members()->attach($user->id, ['role' => 'editor']);

        $this->actingAs($user)->delete(route('settings.account.destroy'), ['password' => 'password1', 'confirm' => 'nope'])
            ->assertSessionHasErrors('confirm');

        $this->actingAs($user)->delete(route('settings.account.destroy'), ['password' => 'password1', 'confirm' => 'DELETE'])
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertModelMissing($own);
        $this->assertModelExists($other);
        $this->assertDatabaseHas('data_deletion_requests', ['source' => 'user', 'status' => 'completed']);
    }

    public function test_contact_form_stores_message_and_ignores_bots(): void
    {
        $this->post(route('contact.submit'), ['name' => 'Ravi', 'email' => 'ravi@example.in', 'message' => 'Hello'])->assertSessionHas('status');
        $this->assertDatabaseHas('contact_messages', ['email' => 'ravi@example.in', 'type' => 'contact']);

        $this->post(route('contact.submit'), ['name' => 'Bot', 'email' => 'bot@example.in', 'message' => 'spam', 'website' => 'http://spam'])->assertSessionHas('status');
        $this->assertDatabaseMissing('contact_messages', ['email' => 'bot@example.in']);
    }

    public function test_notifications_endpoint_and_trial_expiry(): void
    {
        [$user, $workspace] = $this->ownerWithWorkspace();
        $workspace->forceFill(['trial_ends_at' => now()->subHour()])->save();

        $this->artisan('socialxtra:expire-trials')->assertSuccessful();

        $this->assertSame('expired', $workspace->fresh()->subscription_status);
        $this->actingAs($user)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('items.0.title', 'Your free trial has ended');

        $this->actingAs($user)->postJson(route('notifications.read'))->assertOk();
        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }
}

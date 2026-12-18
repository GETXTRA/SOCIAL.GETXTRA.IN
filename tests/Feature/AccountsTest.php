<?php

namespace Tests\Feature;

use App\Models\DataDeletionRequest;
use App\Models\MetaConnection;
use App\Models\SocialAccount;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeGraph;
use Tests\TestCase;
use Tests\Unit\MetaSignedRequestTest;

class AccountsTest extends TestCase
{
    use RefreshDatabase;

    private FakeGraph $graph;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->setMany(['meta.app_id' => '111', 'meta.app_secret' => 'app-secret'], ['meta.app_secret']);
        $this->graph = FakeGraph::install();
    }

    private function fakeLogin(): void
    {
        $this->graph
            ->queue('GET', 'oauth/access_token', [
                ['access_token' => 'short-token', 'token_type' => 'bearer'],
                ['access_token' => 'long-token', 'expires_in' => 5184000],
            ])
            ->on('GET', 'me', ['id' => 'fbuser1', 'name' => 'Kamlesh'])
            ->on('GET', 'me/permissions', ['data' => [['permission' => 'pages_manage_posts', 'status' => 'granted'], ['permission' => 'instagram_basic', 'status' => 'declined']]])
            ->on('GET', 'me/accounts', ['data' => [
                [
                    'id' => 'page1', 'name' => 'Asha Sweets', 'access_token' => 'page-token-1',
                    'picture' => ['data' => ['url' => 'https://cdn.example/p1.jpg']],
                    'instagram_business_account' => ['id' => 'ig1', 'username' => 'ashasweets', 'name' => 'Asha Sweets'],
                ],
                ['id' => 'page2', 'name' => 'Second Page', 'access_token' => 'page-token-2'],
            ]]);
    }

    public function test_connect_redirects_to_facebook_with_state_and_permissions(): void
    {
        [$user] = $this->ownerWithWorkspace();

        $response = $this->actingAs($user)->get(route('accounts.connect'));
        $location = $response->headers->get('Location');

        $this->assertStringStartsWith('https://www.facebook.com/v23.0/dialog/oauth?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $q);
        $this->assertSame('111', $q['client_id']);
        $this->assertSame(route('accounts.callback'), $q['redirect_uri']);
        $this->assertSame(session('meta_oauth_state'), $q['state']);
        $this->assertStringContainsString('instagram_content_publish', $q['scope']);
        $this->assertStringContainsString('pages_manage_posts', $q['scope']);

        app(Settings::class)->set('meta.login_config_id', '999');
        parse_str(parse_url($this->actingAs($user)->get(route('accounts.connect'))->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertSame('999', $q['config_id']);
        $this->assertArrayNotHasKey('scope', $q);
    }

    public function test_connect_requires_meta_credentials(): void
    {
        [$user] = $this->ownerWithWorkspace();
        app(Settings::class)->set('meta.app_secret', null);

        $this->actingAs($user)->get(route('accounts.connect'))->assertRedirect(route('accounts.index'))->assertSessionHasErrors('meta');
    }

    public function test_callback_imports_pages_and_instagram_with_encrypted_tokens(): void
    {
        [$user, $workspace] = $this->ownerWithWorkspace();
        $this->fakeLogin();

        $this->actingAs($user)->withSession(['meta_oauth_state' => 'abc'])
            ->get(route('accounts.callback', ['state' => 'abc', 'code' => 'the-code']))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('status', 'Connected 3 accounts.');

        $this->assertSame(['facebook', 'facebook', 'instagram'], SocialAccount::orderBy('platform')->pluck('platform')->all());
        $ig = SocialAccount::where('platform', 'instagram')->first();
        $this->assertSame('ig1', $ig->external_id);
        $this->assertSame('page1', $ig->page_id);
        $this->assertSame('page-token-1', $ig->access_token);
        $this->assertSame('@ashasweets', $ig->displayName());
        $this->assertSame($workspace->id, $ig->workspace_id);

        $connection = MetaConnection::first();
        $this->assertSame('long-token', $connection->user_token);
        $this->assertSame(['pages_manage_posts'], $connection->scopes);

        $this->assertDatabaseMissing('social_accounts', ['access_token' => 'page-token-1']);
        $this->assertDatabaseMissing('meta_connections', ['user_token' => 'long-token']);

        // Code exchange used the app secret and the exact redirect URI.
        $exchange = $this->graph->sent('GET', 'oauth/access_token')[0]['data'];
        $this->assertSame('the-code', $exchange['code']);
        $this->assertSame(route('accounts.callback'), $exchange['redirect_uri']);

        // User-token calls carry appsecret_proof.
        $me = $this->graph->sent('GET', 'me/accounts')[0]['data'];
        $this->assertSame(hash_hmac('sha256', 'long-token', 'app-secret'), $me['appsecret_proof']);

        $this->actingAs($user)->get(route('accounts.index'))->assertOk()->assertSee('@ashasweets')->assertSee('Second Page');
    }

    public function test_callback_rejects_bad_state_and_cancelled_login(): void
    {
        [$user] = $this->ownerWithWorkspace();

        $this->actingAs($user)->withSession(['meta_oauth_state' => 'abc'])
            ->get(route('accounts.callback', ['state' => 'evil', 'code' => 'x']))
            ->assertSessionHasErrors('meta');

        $this->actingAs($user)->withSession(['meta_oauth_state' => 'abc'])
            ->get(route('accounts.callback', ['state' => 'abc', 'error' => 'access_denied', 'error_description' => 'Permissions error']))
            ->assertSessionHasErrors('meta');

        $this->assertDatabaseCount('social_accounts', 0);
        $this->assertEmpty($this->graph->requests);
    }

    public function test_reconnect_updates_tokens_and_flags_removed_pages(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->fakeLogin();
        $this->actingAs($user)->withSession(['meta_oauth_state' => 'a'])->get(route('accounts.callback', ['state' => 'a', 'code' => 'c']));

        $this->graph->on('GET', 'me/accounts', ['data' => [['id' => 'page1', 'name' => 'Asha Sweets', 'access_token' => 'new-page-token']]]);
        $this->actingAs($user)->post(route('accounts.sync', MetaConnection::first()))->assertSessionHas('status');

        $this->assertSame('new-page-token', SocialAccount::where('external_id', 'page1')->first()->access_token);
        $this->assertSame('needs_reconnect', SocialAccount::where('external_id', 'page2')->first()->status);
        $this->assertSame('needs_reconnect', SocialAccount::where('external_id', 'ig1')->first()->status);
    }

    public function test_disconnect_deletes_account_and_unused_connection(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->fakeLogin();
        $this->actingAs($user)->withSession(['meta_oauth_state' => 'a'])->get(route('accounts.callback', ['state' => 'a', 'code' => 'c']));

        foreach (SocialAccount::all() as $account) {
            $this->actingAs($user)->delete(route('accounts.destroy', $account))->assertRedirect();
        }

        $this->assertDatabaseCount('social_accounts', 0);
        $this->assertDatabaseCount('meta_connections', 0);
    }

    public function test_daily_token_check_flags_invalid_tokens(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->fakeLogin();
        $this->actingAs($user)->withSession(['meta_oauth_state' => 'a'])->get(route('accounts.callback', ['state' => 'a', 'code' => 'c']));

        $this->graph->on('GET', 'debug_token', fn ($request) => ['data' => [
            'is_valid' => ! str_contains($request->url(), 'page-token-2'),
            'error' => ['message' => 'Session has expired'],
        ]]);

        $this->artisan('socialxtra:check-accounts')->assertSuccessful();

        $this->assertSame('needs_reconnect', SocialAccount::where('external_id', 'page2')->first()->status);
        $this->assertSame('active', SocialAccount::where('external_id', 'page1')->first()->status);
        $this->assertSame(1, $user->fresh()->unreadNotifications()->count());
    }

    public function test_meta_deletion_callback_removes_tokens_and_accounts(): void
    {
        [$user] = $this->ownerWithWorkspace();
        $this->fakeLogin();
        $this->actingAs($user)->withSession(['meta_oauth_state' => 'a'])->get(route('accounts.callback', ['state' => 'a', 'code' => 'c']));

        $signed = MetaSignedRequestTest::sign(['algorithm' => 'HMAC-SHA256', 'user_id' => 'fbuser1'], 'app-secret');
        $this->post(route('meta.data-deletion'), ['signed_request' => $signed])->assertOk();

        $this->assertDatabaseCount('social_accounts', 0);
        $this->assertDatabaseCount('meta_connections', 0);
        $this->assertSame('completed', DataDeletionRequest::first()->status);
    }
}

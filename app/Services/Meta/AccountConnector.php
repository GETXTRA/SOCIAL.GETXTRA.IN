<?php

namespace App\Services\Meta;

use App\Models\MetaConnection;
use App\Models\SocialAccount;
use App\Models\Workspace;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

/**
 * Facebook Login for Business: builds the login URL, exchanges the code for a
 * long-lived user token, and imports the Pages (with their linked Instagram
 * professional accounts) the user granted.
 */
class AccountConnector
{
    public function __construct(private readonly Graph $graph, private readonly Settings $settings) {}

    /** Permissions requested when no Login for Business configuration ID is set. */
    public function scopes(): array
    {
        return collect(config('meta.features'))
            ->only(['connect_accounts', 'facebook_publishing', 'instagram_publishing'])
            ->flatMap(fn ($f) => $f['permissions'])
            ->unique()
            ->values()
            ->all();
    }

    public function loginUrl(string $state): string
    {
        $params = [
            'client_id' => $this->graph->appId(),
            'redirect_uri' => route('accounts.callback'),
            'state' => $state,
            'response_type' => 'code',
        ];

        if ($configId = $this->settings->get('meta.login_config_id')) {
            $params['config_id'] = $configId;
        } else {
            $params['scope'] = implode(',', $this->scopes());
        }

        return 'https://www.facebook.com/'.$this->graph->version().'/dialog/oauth?'.http_build_query($params);
    }

    /**
     * @return array{connection: MetaConnection, accounts: int}
     */
    public function connectWithCode(Workspace $workspace, string $code): array
    {
        $short = $this->graph->get('oauth/access_token', [
            'client_id' => $this->graph->appId(),
            'client_secret' => $this->graph->appSecret(),
            'redirect_uri' => route('accounts.callback'),
            'code' => $code,
        ]);

        $long = $this->graph->get('oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $this->graph->appId(),
            'client_secret' => $this->graph->appSecret(),
            'fb_exchange_token' => $short['access_token'],
        ]);

        $token = $long['access_token'];
        $me = $this->graph->get('me', ['fields' => 'id,name'], $token);

        $connection = MetaConnection::withoutGlobalScopes()->updateOrCreate(
            ['workspace_id' => $workspace->id, 'meta_user_id' => (string) $me['id']],
            [
                'name' => $me['name'] ?? null,
                'user_token' => $token,
                'token_expires_at' => isset($long['expires_in']) ? now()->addSeconds((int) $long['expires_in']) : null,
            ],
        );

        $count = $this->sync($connection);

        Audit::log('accounts.connected', $connection, ['accounts' => $count], $workspace->id);

        return ['connection' => $connection, 'accounts' => $count];
    }

    /**
     * Re-import Pages and Instagram accounts with fresh tokens. Page tokens
     * obtained from a long-lived user token do not expire, so this is also
     * how tokens are refreshed.
     */
    public function sync(MetaConnection $connection): int
    {
        $pages = [];
        $next = 'me/accounts';
        $query = [
            'fields' => 'id,name,access_token,picture{url},instagram_business_account{id,username,name,profile_picture_url}',
            'limit' => 100,
        ];

        for ($guard = 0; $next && $guard < 20; $guard++) {
            $result = $this->graph->get($next, $query, $connection->user_token);
            $pages = array_merge($pages, $result['data'] ?? []);
            $cursor = $result['paging']['cursors']['after'] ?? null;
            $next = isset($result['paging']['next']) && $cursor ? 'me/accounts' : null;
            $query['after'] = $cursor;
        }

        $scopes = rescue(fn () => collect($this->graph->get('me/permissions', [], $connection->user_token)['data'] ?? [])
            ->where('status', 'granted')->pluck('permission')->values()->all(), null, false);

        return DB::transaction(function () use ($connection, $pages, $scopes) {
            $connection->forceFill(['scopes' => $scopes])->save();
            $seen = [];

            foreach ($pages as $page) {
                if (empty($page['access_token'])) {
                    continue;
                }

                $seen[] = $this->upsert($connection, 'facebook', (string) $page['id'], [
                    'page_id' => (string) $page['id'],
                    'name' => $page['name'] ?? 'Facebook Page',
                    'username' => null,
                    'avatar_url' => $page['picture']['data']['url'] ?? null,
                    'access_token' => $page['access_token'],
                ]);

                if ($ig = $page['instagram_business_account'] ?? null) {
                    $seen[] = $this->upsert($connection, 'instagram', (string) $ig['id'], [
                        'page_id' => (string) $page['id'],
                        'name' => $ig['name'] ?? $ig['username'] ?? 'Instagram',
                        'username' => $ig['username'] ?? null,
                        'avatar_url' => $ig['profile_picture_url'] ?? null,
                        'access_token' => $page['access_token'],
                    ]);
                }
            }

            // Pages the user no longer granted can't be published to.
            SocialAccount::withoutGlobalScopes()
                ->where('meta_connection_id', $connection->id)
                ->whereNotIn('id', $seen ?: [0])
                ->update(['status' => 'needs_reconnect', 'last_error' => __('Access to this account was not granted in the last Facebook login.')]);

            return count($seen);
        });
    }

    private function upsert(MetaConnection $connection, string $platform, string $externalId, array $data): int
    {
        $account = SocialAccount::withoutGlobalScopes()->updateOrCreate(
            ['workspace_id' => $connection->workspace_id, 'platform' => $platform, 'external_id' => $externalId],
            $data + ['meta_connection_id' => $connection->id, 'status' => 'active', 'last_error' => null, 'token_checked_at' => now()],
        );

        return $account->id;
    }

    /**
     * Validate stored tokens (daily). Accounts whose token Meta no longer
     * accepts are flagged so the owner can reconnect.
     *
     * @return int number of accounts that need reconnecting
     */
    public function checkTokens(): int
    {
        if (! $this->graph->isConfigured()) {
            return 0;
        }

        $appToken = $this->graph->appId().'|'.$this->graph->appSecret();
        $broken = 0;

        SocialAccount::withoutGlobalScopes()->where('status', 'active')->each(function (SocialAccount $account) use ($appToken, &$broken) {
            try {
                $data = $this->graph->get('debug_token', ['input_token' => $account->access_token, 'access_token' => $appToken])['data'] ?? [];
            } catch (GraphException $e) {
                if (! $e->isAuthError()) {
                    return; // Meta unavailable: try again tomorrow
                }
                $data = ['is_valid' => false, 'error' => ['message' => $e->getMessage()]];
            }

            if (! ($data['is_valid'] ?? false)) {
                $account->markNeedsReconnect($data['error']['message'] ?? __('Meta no longer accepts this account’s access token.'));
                $broken++;

                return;
            }

            $account->forceFill(['token_checked_at' => now()])->save();
        });

        return $broken;
    }
}

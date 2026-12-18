<?php

namespace App\Services\Meta;

use App\Support\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Minimal client for the official Meta Graph API.
 * Every call carries an appsecret_proof when the app secret is configured.
 */
class Graph
{
    public function __construct(private readonly Settings $settings) {}

    public function version(): string
    {
        return (string) $this->settings->get('meta.graph_version', config('meta.graph_version'));
    }

    public function appId(): ?string
    {
        return $this->settings->get('meta.app_id');
    }

    public function appSecret(): ?string
    {
        return $this->settings->get('meta.app_secret');
    }

    public function isConfigured(): bool
    {
        return filled($this->appId()) && filled($this->appSecret());
    }

    public function url(string $path): string
    {
        return 'https://graph.facebook.com/'.$this->version().'/'.ltrim($path, '/');
    }

    public function get(string $path, array $query = [], ?string $token = null): array
    {
        return $this->send('get', $path, $query, $token);
    }

    public function post(string $path, array $data = [], ?string $token = null): array
    {
        return $this->send('post', $path, $data, $token);
    }

    /**
     * Facebook resumable upload host, used by Reels and video Stories.
     * The file is pulled by Meta from $fileUrl.
     */
    public function ruploadFromUrl(string $videoId, string $fileUrl, string $token): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'OAuth '.$token,
                'file_url' => $fileUrl,
            ])->timeout(120)->post('https://rupload.facebook.com/video-upload/'.$this->version().'/'.$videoId);
        } catch (ConnectionException $e) {
            throw new GraphException('Could not reach Meta: '.$e->getMessage());
        }

        return $this->decode($response);
    }

    private function send(string $method, string $path, array $params, ?string $token): array
    {
        if ($token !== null) {
            $params['access_token'] = $token;

            if ($secret = $this->appSecret()) {
                $params['appsecret_proof'] = hash_hmac('sha256', $token, $secret);
            }
        }

        try {
            $request = Http::acceptJson()->timeout(60);
            $response = $method === 'get'
                ? $request->get($this->url($path), $params)
                : $request->asForm()->post($this->url($path), $params);
        } catch (ConnectionException $e) {
            throw new GraphException('Could not reach Meta: '.$e->getMessage());
        }

        return $this->decode($response);
    }

    private function decode(Response $response): array
    {
        $json = $response->json();

        if ($response->successful() && is_array($json) && ! isset($json['error'])) {
            return $json;
        }

        $error = is_array($json) ? ($json['error'] ?? []) : [];
        $message = $error['error_user_msg'] ?? $error['message'] ?? 'Meta returned HTTP '.$response->status();

        throw new GraphException(
            (string) $message,
            (int) ($error['code'] ?? 0),
            isset($error['error_subcode']) ? (int) $error['error_subcode'] : null,
            $response->status(),
            (bool) ($error['is_transient'] ?? false),
        );
    }
}

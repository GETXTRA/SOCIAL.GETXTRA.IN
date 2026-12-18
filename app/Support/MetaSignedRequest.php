<?php

namespace App\Support;

/**
 * Parses and verifies a Meta "signed_request" (HMAC-SHA256 with the app secret),
 * as sent to the Data Deletion Request Callback.
 */
class MetaSignedRequest
{
    /**
     * @return array<string, mixed>|null Decoded payload, or null if missing/invalid.
     */
    public static function parse(?string $signedRequest, ?string $appSecret): ?array
    {
        if (! $signedRequest || ! $appSecret || ! str_contains($signedRequest, '.')) {
            return null;
        }

        [$encodedSignature, $encodedPayload] = explode('.', $signedRequest, 2);

        $signature = self::base64UrlDecode($encodedSignature);
        $payload = json_decode(self::base64UrlDecode($encodedPayload), true);

        if (! is_array($payload) || strtoupper($payload['algorithm'] ?? '') !== 'HMAC-SHA256') {
            return null;
        }

        $expected = hash_hmac('sha256', $encodedPayload, $appSecret, true);

        return hash_equals($expected, $signature) ? $payload : null;
    }

    public static function base64UrlDecode(string $input): string
    {
        return (string) base64_decode(strtr($input, '-_', '+/'), false);
    }

    public static function base64UrlEncode(string $input): string
    {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }
}

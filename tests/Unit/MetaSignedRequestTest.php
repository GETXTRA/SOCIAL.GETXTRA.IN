<?php

namespace Tests\Unit;

use App\Support\MetaSignedRequest;
use PHPUnit\Framework\TestCase;

class MetaSignedRequestTest extends TestCase
{
    public static function sign(array $payload, string $secret): string
    {
        $encoded = MetaSignedRequest::base64UrlEncode(json_encode($payload));
        $signature = MetaSignedRequest::base64UrlEncode(hash_hmac('sha256', $encoded, $secret, true));

        return $signature.'.'.$encoded;
    }

    public function test_parses_valid_request(): void
    {
        $signed = self::sign(['algorithm' => 'HMAC-SHA256', 'user_id' => '1234567890'], 'app-secret');

        $this->assertSame('1234567890', MetaSignedRequest::parse($signed, 'app-secret')['user_id']);
    }

    public function test_rejects_wrong_secret_tampering_and_bad_input(): void
    {
        $signed = self::sign(['algorithm' => 'HMAC-SHA256', 'user_id' => '1'], 'app-secret');
        [$sig] = explode('.', $signed);
        $tampered = $sig.'.'.MetaSignedRequest::base64UrlEncode(json_encode(['algorithm' => 'HMAC-SHA256', 'user_id' => '2']));

        $this->assertNull(MetaSignedRequest::parse($signed, 'other-secret'));
        $this->assertNull(MetaSignedRequest::parse($tampered, 'app-secret'));
        $this->assertNull(MetaSignedRequest::parse('garbage', 'app-secret'));
        $this->assertNull(MetaSignedRequest::parse($signed, null));
        $this->assertNull(MetaSignedRequest::parse(self::sign(['algorithm' => 'none', 'user_id' => '1'], 's'), 's'));
    }
}

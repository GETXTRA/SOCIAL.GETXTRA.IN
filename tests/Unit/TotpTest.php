<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** RFC 6238 Appendix B test vectors (SHA1, 8 digits). */
    public static function rfcVectors(): array
    {
        return [
            [59, '94287082'],
            [1111111109, '07081804'],
            [1111111111, '14050471'],
            [1234567890, '89005924'],
            [2000000000, '69279037'],
            [20000000000, '65353130'],
        ];
    }

    #[DataProvider('rfcVectors')]
    public function test_matches_rfc_6238_vectors(int $time, string $expected): void
    {
        $totp = new Totp(digits: 8);
        $secret = Totp::base32Encode('12345678901234567890');

        $this->assertSame($expected, $totp->codeAt($secret, $totp->timestep($time)));
    }

    public function test_verifies_current_code_and_blocks_replay(): void
    {
        $totp = new Totp;
        $secret = $totp->generateSecret();
        $now = 1_700_000_000;
        $code = $totp->codeAt($secret, $totp->timestep($now));

        $step = $totp->verify($secret, $code, timestamp: $now);
        $this->assertSame($totp->timestep($now), $step);

        $this->assertNull($totp->verify($secret, $code, lastUsedTimestep: $step, timestamp: $now));
    }

    public function test_accepts_one_step_of_clock_drift_only(): void
    {
        $totp = new Totp;
        $secret = $totp->generateSecret();
        $now = 1_700_000_000;

        $previous = $totp->codeAt($secret, $totp->timestep($now) - 1);
        $tooOld = $totp->codeAt($secret, $totp->timestep($now) - 3);

        $this->assertNotNull($totp->verify($secret, $previous, timestamp: $now));
        $this->assertNull($totp->verify($secret, $tooOld, timestamp: $now));
    }

    public function test_rejects_malformed_codes(): void
    {
        $totp = new Totp;
        $secret = $totp->generateSecret();

        $this->assertNull($totp->verify($secret, 'abcdef'));
        $this->assertNull($totp->verify($secret, '12345'));
    }

    public function test_base32_round_trip(): void
    {
        $bytes = random_bytes(20);

        $this->assertSame($bytes, Totp::base32Decode(Totp::base32Encode($bytes)));
    }

    public function test_provisioning_uri(): void
    {
        $uri = (new Totp)->provisioningUri('JBSWY3DPEHPK3PXP', 'a@b.in', 'SocialXTRA');

        $this->assertStringStartsWith('otpauth://totp/SocialXTRA:a%40b.in?', $uri);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $uri);
        $this->assertStringContainsString('issuer=SocialXTRA', $uri);
    }
}

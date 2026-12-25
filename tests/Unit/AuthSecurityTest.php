<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Libraries\AuthSecurity;
use PHPUnit\Framework\TestCase;

final class AuthSecurityTest extends TestCase
{
    public function testPasswordHashIsOneWayAndVerifiable(): void
    {
        $plain = 'Toko Online#2026A';
        $hash = AuthSecurity::hashPassword($plain);
        self::assertNotSame($plain, $hash);
        self::assertTrue(AuthSecurity::verifyPassword($plain, $hash));
        self::assertFalse(AuthSecurity::verifyPassword('salah', $hash));
    }

    public function testSamePasswordGetsDifferentSaltedHashes(): void
    {
        self::assertNotSame(
            AuthSecurity::hashPassword('Toko Online#2026A'),
            AuthSecurity::hashPassword('Toko Online#2026A')
        );
    }

    public function testPasswordPolicyAcceptsStrongPassword(): void
    {
        self::assertSame([], AuthSecurity::passwordErrors('Toko Online#2026A'));
    }

    public function testPasswordPolicyRejectsWeakPassword(): void
    {
        $errors = AuthSecurity::passwordErrors('password123');
        self::assertArrayHasKey('huruf_besar', $errors);
        self::assertArrayHasKey('simbol', $errors);
        self::assertArrayHasKey('umum', $errors);
    }

    public function testGeneratedTokenIsRandomAndOnlyHashIsStored(): void
    {
        $a = AuthSecurity::createToken();
        $b = AuthSecurity::createToken();
        self::assertNotSame($a, $b);
        self::assertSame(64, strlen($a));
        self::assertNotSame($a, AuthSecurity::hashToken($a));
        self::assertSame(hash('sha256', $a), AuthSecurity::hashToken($a));
    }

    public function testTotpMatchesKnownRfcVector(): void
    {
        // RFC 6238 SHA-1 vector, secret "12345678901234567890", time 59 => 287082
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        self::assertSame('287082', AuthSecurity::totpAt($secret, intdiv(59, 30)));
        self::assertTrue(AuthSecurity::verifyTotp($secret, '287082', 59, 0));
        self::assertFalse(AuthSecurity::verifyTotp($secret, '000000', 59, 0));
    }

    public function testInvalidTotpFormatIsRejected(): void
    {
        self::assertFalse(AuthSecurity::verifyTotp('ABC', '12345', 100, 1));
    }
}

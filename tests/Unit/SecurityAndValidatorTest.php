<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class SecurityAndValidatorTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testEscapeNeutralizesXssPayloads(): void
    {
        $payload = '<script>alert("xss")</script>\'&';
        $escaped = Security::e($payload);

        self::assertStringNotContainsString('<script>', $escaped);
        self::assertSame('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;&#039;&amp;', $escaped);
        self::assertSame('', Security::e(null));
    }

    public function testCsrfTokenGenerationAndVerification(): void
    {
        $token = Security::csrfToken();

        self::assertSame(64, strlen($token));
        self::assertTrue(Security::verifyCsrfToken($token));
        self::assertFalse(Security::verifyCsrfToken('invalid-token'));
        self::assertFalse(Security::verifyCsrfToken(null));
        self::assertFalse(Security::verifyCsrfToken(''));
    }

    public function testPositiveIntRejectsNonIntegersAndZero(): void
    {
        self::assertSame(15, Validator::positiveInt('15'));
        self::assertSame(1, Validator::positiveInt(1));
        self::assertNull(Validator::positiveInt('0'));
        self::assertNull(Validator::positiveInt('-5'));
        self::assertNull(Validator::positiveInt('10.5'));
        self::assertNull(Validator::positiveInt('1e2'));
        self::assertNull(Validator::positiveInt('abc'));
        self::assertNull(Validator::positiveInt("1 OR 1=1"));
    }

    public function testDatesTimesEmailsAndPasswords(): void
    {
        self::assertTrue(Validator::isValidDate('2026-03-15'));
        self::assertFalse(Validator::isValidDate('2026-02-30'));
        self::assertFalse(Validator::isValidDate('15-03-2026'));

        self::assertTrue(Validator::isValidTime('08:30'));
        self::assertTrue(Validator::isValidTime('18:00:00'));
        self::assertFalse(Validator::isValidTime('25:99'));

        self::assertTrue(Validator::isValidEmail('admin@gimnasio.local'));
        self::assertFalse(Validator::isValidEmail('correo-invalido'));

        self::assertTrue(Validator::isStrongPassword('GymPass2026'));
        self::assertFalse(Validator::isStrongPassword('1234567'));
        self::assertFalse(Validator::isStrongPassword('sololetras'));
        self::assertFalse(Validator::isStrongPassword('12345678'));
    }

    public function testDecimalValidation(): void
    {
        self::assertSame(50.25, Validator::positiveDecimal('50.25'));
        self::assertNull(Validator::positiveDecimal('0'));
        self::assertNull(Validator::positiveDecimal('-10'));
        self::assertNull(Validator::positiveDecimal('10.999'));
        self::assertSame(0.0, Validator::nonNegativeDecimal('0'));
    }
}

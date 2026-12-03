<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tests\Unit\Core\Security\TwoFactor;

use PHPUnit\Framework\TestCase;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\Totp;

class TotpTest extends TestCase
{
    /** The SHA-1 seed of RFC 6238, appendix B, in base32. */
    private const RFC_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    /**
     * @dataProvider getRfcVectors
     */
    public function testAcceptsTheCodesOfTheRfc(int $timestamp, string $code): void
    {
        $totp = new Totp();

        $this->assertSame(intdiv($timestamp, Totp::PERIOD), $totp->verify(self::RFC_SECRET, $code, $timestamp));
    }

    public static function getRfcVectors(): iterable
    {
        // The last six digits of the eight-digit codes of the RFC.
        yield [59, '287082'];
        yield [1111111109, '081804'];
        yield [1111111111, '050471'];
        yield [1234567890, '005924'];
        yield [2000000000, '279037'];
    }

    public function testAcceptsTheNeighbourPeriodsOnly(): void
    {
        $totp = new Totp();

        $this->assertSame(37037036, $totp->verify(self::RFC_SECRET, '081804', 1111111109 + Totp::PERIOD));
        $this->assertSame(37037036, $totp->verify(self::RFC_SECRET, '081804', 1111111109 - Totp::PERIOD));
        $this->assertNull($totp->verify(self::RFC_SECRET, '081804', 1111111109 + 2 * Totp::PERIOD));
    }

    public function testRefusesACodeAlreadyUsed(): void
    {
        $totp = new Totp();

        $this->assertNull($totp->verify(self::RFC_SECRET, '081804', 1111111109, 37037036));
        $this->assertNull($totp->verify(self::RFC_SECRET, '081804', 1111111109, 37037037));
        $this->assertSame(37037036, $totp->verify(self::RFC_SECRET, '081804', 1111111109, 37037035));
    }

    /**
     * @dataProvider getMalformedInputs
     */
    public function testRefusesMalformedInput(string $secret, string $code): void
    {
        $this->assertNull((new Totp())->verify($secret, $code, 1111111109));
    }

    public static function getMalformedInputs(): iterable
    {
        yield 'wrong code' => [self::RFC_SECRET, '081805'];
        yield 'too short' => [self::RFC_SECRET, '81804'];
        yield 'letters' => [self::RFC_SECRET, '08180a'];
        yield 'empty secret' => ['', '081804'];
        yield 'not base32' => ['GEZDGNBV1890', '081804'];
    }

    public function testIgnoresSpacesInTheCode(): void
    {
        $this->assertSame(37037036, (new Totp())->verify(self::RFC_SECRET, '081 804', 1111111109));
    }

    public function testGeneratesSecretsItCanVerify(): void
    {
        $totp = new Totp();
        $secret = $totp->generateSecret();

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
        $this->assertNotSame($secret, $totp->generateSecret());
    }

    public function testBuildsTheUriAnAuthenticatorApplicationReads(): void
    {
        $this->assertSame(
            'otpauth://totp/My%20Shop:jane%40example.com?secret=' . self::RFC_SECRET . '&issuer=My%20Shop&algorithm=SHA1&digits=6&period=30',
            (new Totp())->getProvisioningUri('My Shop', 'jane@example.com', self::RFC_SECRET)
        );
    }
}

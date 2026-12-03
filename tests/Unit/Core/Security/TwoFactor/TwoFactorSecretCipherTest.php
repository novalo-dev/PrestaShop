<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tests\Unit\Core\Security\TwoFactor;

use Defuse\Crypto\Key;
use PHPUnit\Framework\TestCase;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\TwoFactorSecretCipher;

class TwoFactorSecretCipherTest extends TestCase
{
    public function testDecryptsWhatItEncrypted(): void
    {
        $cipher = new TwoFactorSecretCipher(Key::createNewRandomKey()->saveToAsciiSafeString());
        $encrypted = $cipher->encrypt('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ');

        $this->assertStringNotContainsString('GEZDGNBVGY3TQOJQ', $encrypted);
        $this->assertLessThanOrEqual(255, strlen($encrypted));
        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $cipher->decrypt($encrypted));
    }

    public function testReturnsNullForAnotherKey(): void
    {
        $encrypted = (new TwoFactorSecretCipher(Key::createNewRandomKey()->saveToAsciiSafeString()))->encrypt('GEZDGNBVGY3TQOJQ');

        $this->assertNull((new TwoFactorSecretCipher(Key::createNewRandomKey()->saveToAsciiSafeString()))->decrypt($encrypted));
    }
}

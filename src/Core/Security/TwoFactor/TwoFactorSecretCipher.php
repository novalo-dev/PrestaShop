<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShop\PrestaShop\Core\Security\TwoFactor;

use Defuse\Crypto\Crypto;
use Defuse\Crypto\Exception\CryptoException;
use Defuse\Crypto\Key;

/**
 * Keeps the authenticator secrets of the employees encrypted in the database: a dump of the
 * employee table alone must not be enough to generate their codes.
 */
final class TwoFactorSecretCipher
{
    public function __construct(
        private readonly string $encryptionKey,
    ) {
    }

    public function encrypt(string $secret): string
    {
        return Crypto::encrypt($secret, Key::loadFromAsciiSafeString($this->encryptionKey));
    }

    public function decrypt(string $encryptedSecret): ?string
    {
        try {
            return Crypto::decrypt($encryptedSecret, Key::loadFromAsciiSafeString($this->encryptionKey));
        } catch (CryptoException) {
            return null;
        }
    }
}

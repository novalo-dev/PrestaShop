<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Security\Admin\TwoFactor;

use PrestaShop\PrestaShop\Core\ConfigurationInterface;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\ProvisioningQrCode;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\Totp;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * The secret an employee is setting up, kept in the session until a code confirms it:
 * the profile shows it in the popup, and the same secret is checked when the code comes back.
 */
final class TwoFactorSetup
{
    private const SESSION_KEY = '_prestashop_two_factor_setup';

    public function __construct(
        private readonly Totp $totp,
        private readonly ProvisioningQrCode $qrCode,
        private readonly ConfigurationInterface $configuration,
    ) {
    }

    public function secretFor(SessionInterface $session, int $employeeId): string
    {
        $setup = $session->get(self::SESSION_KEY);
        if (!is_array($setup) || ($setup['employeeId'] ?? null) !== $employeeId || !is_string($setup['secret'] ?? null)) {
            $setup = ['employeeId' => $employeeId, 'secret' => $this->totp->generateSecret()];
            $session->set(self::SESSION_KEY, $setup);
        }

        return $setup['secret'];
    }

    /**
     * @return array{qrCode: string, secret: string}
     */
    public function view(SessionInterface $session, int $employeeId, string $email): array
    {
        $secret = $this->secretFor($session, $employeeId);
        $provisioningUri = $this->totp->getProvisioningUri((string) $this->configuration->get('PS_SHOP_NAME'), $email, $secret);

        return [
            'qrCode' => $this->qrCode->toSvgDataUri($provisioningUri),
            // Grouped by four, as the applications show a key typed by hand.
            'secret' => trim(chunk_split($secret, 4, ' ')),
        ];
    }

    public function forget(SessionInterface $session): void
    {
        $session->remove(self::SESSION_KEY);
    }
}

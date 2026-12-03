<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Security\Admin\TwoFactor;

use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Remembers, between the password and the code, which employee gave the right password. It
 * expires quickly and after a few wrong codes, so that guessing a code always costs a password.
 */
final class PendingTwoFactorLogin
{
    private const SESSION_KEY = '_prestashop_pending_two_factor_login';

    private const LIFETIME = 300;

    private const MAX_ATTEMPTS = 5;

    public function start(SessionInterface $session, string $userIdentifier, bool $stayLoggedIn): void
    {
        $session->set(self::SESSION_KEY, [
            'identifier' => $userIdentifier,
            'stayLoggedIn' => $stayLoggedIn,
            'expiresAt' => time() + self::LIFETIME,
            'failures' => 0,
        ]);
    }

    /**
     * Null when no login waits for its code, or when it expired.
     */
    public function getUserIdentifier(SessionInterface $session): ?string
    {
        return $this->get($session)['identifier'] ?? null;
    }

    public function wantsToStayLoggedIn(SessionInterface $session): bool
    {
        return $this->get($session)['stayLoggedIn'] ?? false;
    }

    public function recordFailure(SessionInterface $session): void
    {
        $pending = $this->get($session);
        if ($pending === null) {
            return;
        }

        ++$pending['failures'];
        if ($pending['failures'] >= self::MAX_ATTEMPTS) {
            $this->clear($session);

            return;
        }
        $session->set(self::SESSION_KEY, $pending);
    }

    public function clear(SessionInterface $session): void
    {
        $session->remove(self::SESSION_KEY);
    }

    /**
     * @return array{identifier: string, stayLoggedIn: bool, expiresAt: int, failures: int}|null
     */
    private function get(SessionInterface $session): ?array
    {
        $pending = $session->get(self::SESSION_KEY);
        if (!is_array($pending) || !isset($pending['identifier'], $pending['expiresAt']) || $pending['expiresAt'] < time()) {
            return null;
        }

        return $pending;
    }
}

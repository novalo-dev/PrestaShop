<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Security\Admin\TwoFactor;

use DateTimeImmutable;
use PrestaShopBundle\Entity\Employee\Employee;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Authenticator\FormLoginAuthenticator;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * After a login with the password alone, asks the first page to remind the employee
 * to turn on two-step verification, unless they postponed it.
 */
final class TwoFactorReminderSubscriber implements EventSubscriberInterface
{
    /** Read once, by the first page drawn after the login. */
    public const SESSION_KEY = '_prestashop_two_factor_reminder';

    public static function getSubscribedEvents(): array
    {
        return [LoginSuccessEvent::class => 'onLoginSuccess'];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        // A login kept by "Stay logged in" is no login the employee made: no reminder there.
        if (!$event->getAuthenticator() instanceof FormLoginAuthenticator) {
            return;
        }

        $employee = $event->getUser();
        if (!$employee instanceof Employee || $employee->hasTwoFactorEnabled()) {
            return;
        }

        $postponedUntil = $employee->getTwoFactorReminderAt();
        if ($postponedUntil !== null && $postponedUntil > new DateTimeImmutable()) {
            return;
        }

        $event->getRequest()->getSession()->set(self::SESSION_KEY, true);
    }
}

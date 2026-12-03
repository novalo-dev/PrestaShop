<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Security\Admin\TwoFactor;

use PrestaShopBundle\Entity\Employee\Employee;
use PrestaShopBundle\Security\Admin\Exception\TwoFactorRequiredException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Authenticator\FormLoginAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/**
 * Turns the password form into the first of two steps for an employee who set up an
 * authenticator: the login fails on purpose and the code page takes over.
 */
final class TwoFactorPasswordStepSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly PendingTwoFactorLogin $pendingLogin,
        private readonly RequestStack $requestStack,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // After CheckCredentialsListener (priority 0): only a right password reaches the code step.
        return [CheckPassportEvent::class => ['onCheckPassport', -10]];
    }

    public function onCheckPassport(CheckPassportEvent $event): void
    {
        if (!$event->getAuthenticator() instanceof FormLoginAuthenticator) {
            return;
        }

        $passport = $event->getPassport();
        if (!$passport->hasBadge(PasswordCredentials::class) || !$passport->getBadge(PasswordCredentials::class)->isResolved()) {
            return;
        }

        $employee = $passport->getUser();
        if (!$employee instanceof Employee || !$employee->hasTwoFactorEnabled()) {
            return;
        }

        $request = $this->requestStack->getMainRequest();
        $this->pendingLogin->start(
            $request->getSession(),
            $employee->getUserIdentifier(),
            filter_var($request->request->get('stay_logged_in'), FILTER_VALIDATE_BOOL)
        );

        throw new TwoFactorRequiredException();
    }
}

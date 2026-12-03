<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Security\Admin\TwoFactor;

use Doctrine\ORM\EntityManagerInterface;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\Totp;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\TwoFactorSecretCipher;
use PrestaShopBundle\Entity\Employee\Employee;
use PrestaShopBundle\Entity\Repository\EmployeeRepository;
use PrestaShopBundle\Security\Admin\AdminAuthenticationSuccessHandler;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Second step of the back-office login: the code of the authenticator application, for the
 * employee whose password was accepted by the first step (PendingTwoFactorLogin).
 */
final class TwoFactorAuthenticator extends AbstractAuthenticator
{
    public const ROUTE = 'admin_login_two_factor';

    public const CSRF_TOKEN_ID = 'admin_login_two_factor';

    public function __construct(
        private readonly PendingTwoFactorLogin $pendingLogin,
        private readonly EmployeeRepository $employeeRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Totp $totp,
        private readonly TwoFactorSecretCipher $secretCipher,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly AdminAuthenticationSuccessHandler $successHandler,
        private readonly RouterInterface $router,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function supports(Request $request): bool
    {
        return $request->isMethod('POST') && $request->attributes->get('_route') === self::ROUTE;
    }

    public function authenticate(Request $request): Passport
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken(self::CSRF_TOKEN_ID, (string) $request->request->get('_csrf_token')))) {
            throw new InvalidCsrfTokenException('Invalid CSRF token.');
        }

        $session = $request->getSession();
        $identifier = $this->pendingLogin->getUserIdentifier($session);
        if ($identifier === null) {
            throw new BadCredentialsException('No login is waiting for a code.');
        }

        $employee = $this->employeeRepository->loadEmployeeByIdentifier($identifier, true);
        $encryptedSecret = $employee instanceof Employee ? $employee->getTwoFactorSecret() : null;
        if ($encryptedSecret === null || !$employee->isActive()) {
            $this->pendingLogin->clear($session);

            throw new BadCredentialsException('The employee no longer expects a code.');
        }

        $secret = $this->secretCipher->decrypt($encryptedSecret);
        $step = $secret === null ? null : $this->totp->verify(
            $secret,
            (string) $request->request->get('two_factor_code'),
            time(),
            $employee->getTwoFactorLastStep()
        );
        if ($step === null) {
            $this->pendingLogin->recordFailure($session);

            throw new BadCredentialsException('Invalid authenticator code.');
        }

        // Spent before the session opens, so the same code cannot open a second one.
        $employee->setTwoFactorLastStep($step);
        $this->entityManager->flush();
        $this->pendingLogin->clear($session);

        // Enabled by Symfony only when the request carries stay_logged_in, as on the password form.
        return new SelfValidatingPassport(new UserBadge($identifier), [new RememberMeBadge()]);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return $this->successHandler->onAuthenticationSuccess($request, $token);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $session = $request->getSession();
        $stillWaiting = $this->pendingLogin->getUserIdentifier($session) !== null;
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('error', $stillWaiting
                ? $this->translator->trans('This code is not valid. Check that the time of your phone is right, then type the new code.', [], 'Admin.Login.Notification')
                : $this->translator->trans('Your login expired. Please log in again.', [], 'Admin.Login.Notification')
            );
        }

        return new RedirectResponse($this->router->generate($stillWaiting ? self::ROUTE : 'admin_login'));
    }
}

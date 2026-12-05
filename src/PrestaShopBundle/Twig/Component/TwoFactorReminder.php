<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Twig\Component;

use PrestaShopBundle\Controller\Admin\Configure\AdvancedParameters\EmployeeTwoFactorController;
use PrestaShopBundle\Security\Admin\TwoFactor\TwoFactorReminderSubscriber;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * The popup asking an employee to turn on two-step verification, after a login with the password
 * alone. Only pages of the new theme draw it: an older page leaves it to the next new one.
 */
#[AsTwigComponent(template: '@PrestaShop/Admin/Component/Layout/two_factor_reminder.html.twig')]
final class TwoFactorReminder
{
    public bool $shown = false;

    public string $csrfTokenId = EmployeeTwoFactorController::REMINDER_CSRF_TOKEN_ID;

    public string $openSetupParameter = EmployeeTwoFactorController::OPEN_SETUP_PARAMETER;

    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    public function mount(): void
    {
        $request = $this->requestStack->getMainRequest();
        if ($request === null || !$request->hasSession()) {
            return;
        }

        // Taken by the first page that draws it: the next pages of the session show nothing.
        $this->shown = (bool) $request->getSession()->remove(TwoFactorReminderSubscriber::SESSION_KEY);
    }
}

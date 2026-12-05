<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Controller\Admin\Configure\AdvancedParameters;

use PrestaShop\PrestaShop\Core\Domain\Employee\Command\DisableEmployeeTwoFactorCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\Command\EnableEmployeeTwoFactorCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\Command\PostponeEmployeeTwoFactorReminderCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeConstraintException;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeNotFoundException;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\InvalidTwoFactorCodeException;
use PrestaShop\PrestaShop\Core\Domain\Employee\Query\GetEmployeeTwoFactorStatus;
use PrestaShop\PrestaShop\Core\Employee\Access\EmployeeFormAccessCheckerInterface;
use PrestaShop\PrestaShop\Core\Security\Permission;
use PrestaShopBundle\Controller\Admin\PrestaShopAdminController;
use PrestaShopBundle\Security\Admin\TwoFactor\TwoFactorSetup;
use PrestaShopBundle\Security\Attribute\DemoRestricted;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * The authenticator application of an employee: set up by the employee alone, from the popup
 * of their own profile, and turned off by the employee or reset by someone allowed to edit
 * them (a lost phone).
 */
final class EmployeeTwoFactorController extends PrestaShopAdminController
{
    public const CSRF_TOKEN_ID = 'employee_two_factor';

    public const REMINDER_CSRF_TOKEN_ID = 'employee_two_factor_reminder';

    /** Added to the profile address to open the setup popup on arrival. */
    public const OPEN_SETUP_PARAMETER = 'two_factor';

    #[DemoRestricted(redirectRoute: 'admin_employees_index')]
    public function setupAction(Request $request, TwoFactorSetup $setup): RedirectResponse
    {
        // Always the employee who is logged in: nobody sets up the phone of someone else.
        $employeeId = $this->getEmployeeContext()->getEmployee()->getId();
        if ($this->dispatchQuery(new GetEmployeeTwoFactorStatus($employeeId))) {
            return $this->redirectToProfile($employeeId);
        }

        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, (string) $request->request->get('_csrf_token'))) {
            $this->addFlash('error', $this->trans('Invalid token', [], 'Admin.Notifications.Error'));

            return $this->redirectToProfile($employeeId);
        }

        $session = $request->getSession();
        try {
            $this->dispatchCommand(new EnableEmployeeTwoFactorCommand(
                $employeeId,
                $setup->secretFor($session, $employeeId),
                (string) $request->request->get('two_factor_code')
            ));
        } catch (InvalidTwoFactorCodeException) {
            $this->addFlash('error', $this->trans('This code is not valid. Check that the time of your phone is right, then type the new code.', [], 'Admin.Advparameters.Notification'));

            // Back to the popup, with the same QR code: the application already holds it.
            return $this->redirectToProfile($employeeId, true);
        }

        $setup->forget($session);
        $this->addFlash('success', $this->trans('Two-step verification is on. Your code will be asked at each login.', [], 'Admin.Advparameters.Notification'));

        return $this->redirectToProfile($employeeId);
    }

    #[DemoRestricted(redirectRoute: 'admin_employees_index')]
    public function disableAction(int $employeeId, Request $request, EmployeeFormAccessCheckerInterface $formAccessChecker): RedirectResponse
    {
        $isOwnProfile = $this->getEmployeeContext()->getEmployee()->getId() === $employeeId;
        // Someone else's authenticator: the same rights as editing that employee.
        $allowed = $isOwnProfile || (
            $this->isGranted(Permission::UPDATE, $request->get('_legacy_controller'))
            && $formAccessChecker->canAccessEditFormFor($employeeId)
        );
        if (!$allowed) {
            $this->addFlash('error', $this->trans('You do not have permission to update this.', [], 'Admin.Notifications.Error'));

            return $this->redirectToRoute('admin_employees_index');
        }

        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, (string) $request->request->get('_csrf_token'))) {
            $this->addFlash('error', $this->trans('Invalid token', [], 'Admin.Notifications.Error'));

            return $this->redirectToProfile($employeeId);
        }

        try {
            $this->dispatchCommand(new DisableEmployeeTwoFactorCommand($employeeId));
            $this->addFlash('success', $isOwnProfile
                ? $this->trans('Two-step verification is off. Only your password will be asked at login.', [], 'Admin.Advparameters.Notification')
                : $this->trans('Two-step verification of this employee is reset. They set it up again from their own profile.', [], 'Admin.Advparameters.Notification')
            );
        } catch (EmployeeNotFoundException) {
            return $this->redirectToRoute('admin_employees_index');
        }

        return $this->redirectToProfile($employeeId);
    }

    public function remindLaterAction(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid(self::REMINDER_CSRF_TOKEN_ID, (string) $request->request->get('_csrf_token'))) {
            $this->addFlash('error', $this->trans('Invalid token', [], 'Admin.Notifications.Error'));

            return $this->backToReminder($request);
        }

        $days = $request->request->getInt('days');
        try {
            $this->dispatchCommand(new PostponeEmployeeTwoFactorReminderCommand(
                $this->getEmployeeContext()->getEmployee()->getId(),
                $days
            ));
            $this->addFlash('success', $days === 1
                ? $this->trans('We will remind you in 24 hours.', [], 'Admin.Advparameters.Notification')
                : $this->trans('We will remind you in %days% days.', ['%days%' => $days], 'Admin.Advparameters.Notification')
            );
        } catch (EmployeeConstraintException) {
            $this->addFlash('error', $this->trans('This delay is not available.', [], 'Admin.Advparameters.Notification'));
        }

        return $this->backToReminder($request);
    }

    /**
     * Back to the page the reminder was drawn on: a page of the new theme, which shows the message.
     * The home page may still be one of the old theme, which would keep it for a later page.
     */
    private function backToReminder(Request $request): RedirectResponse
    {
        $back = (string) $request->request->get('back');
        // Only a page of this back office, never an address of another site.
        if (str_starts_with($back, $request->getBasePath() . '/') && !str_starts_with($back, '//')) {
            return $this->redirect($back);
        }

        return $this->redirectToRoute('admin_homepage');
    }

    private function redirectToProfile(int $employeeId, bool $openSetup = false): RedirectResponse
    {
        $parameters = ['employeeId' => $employeeId];
        if ($openSetup) {
            $parameters[self::OPEN_SETUP_PARAMETER] = 'setup';
        }

        return $this->redirectToRoute('admin_employees_edit', $parameters);
    }
}

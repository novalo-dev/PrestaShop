<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Controller\Admin\Configure\AdvancedParameters;

use PrestaShop\PrestaShop\Core\Domain\Employee\Command\DisableEmployeeTwoFactorCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\Command\EnableEmployeeTwoFactorCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeNotFoundException;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\InvalidTwoFactorCodeException;
use PrestaShop\PrestaShop\Core\Domain\Employee\Query\GetEmployeeTwoFactorStatus;
use PrestaShop\PrestaShop\Core\Employee\Access\EmployeeFormAccessCheckerInterface;
use PrestaShop\PrestaShop\Core\Security\Permission;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\ProvisioningQrCode;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\Totp;
use PrestaShopBundle\Controller\Admin\PrestaShopAdminController;
use PrestaShopBundle\Security\Attribute\DemoRestricted;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The authenticator application of an employee: set up by the employee from their own profile,
 * turned off by the employee or by someone allowed to edit them (a lost phone).
 */
final class EmployeeTwoFactorController extends PrestaShopAdminController
{
    private const CSRF_TOKEN_ID = 'employee_two_factor';

    /** The secret being set up lives in the session until a code confirms it. */
    private const SETUP_SESSION_KEY = '_prestashop_two_factor_setup';

    #[DemoRestricted(redirectRoute: 'admin_employees_index')]
    public function setupAction(Request $request, Totp $totp, ProvisioningQrCode $qrCode): Response
    {
        $employeeId = $this->getEmployeeContext()->getEmployee()->getId();
        if ($this->dispatchQuery(new GetEmployeeTwoFactorStatus($employeeId))) {
            return $this->redirectToProfile($employeeId);
        }

        $session = $request->getSession();
        $setup = $session->get(self::SETUP_SESSION_KEY);
        if (!is_array($setup) || ($setup['employeeId'] ?? null) !== $employeeId) {
            $setup = ['employeeId' => $employeeId, 'secret' => $totp->generateSecret()];
            $session->set(self::SETUP_SESSION_KEY, $setup);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, (string) $request->request->get('_csrf_token'))) {
                $this->addFlash('error', $this->trans('Invalid token', [], 'Admin.Notifications.Error'));
            } else {
                try {
                    $this->dispatchCommand(new EnableEmployeeTwoFactorCommand(
                        $employeeId,
                        $setup['secret'],
                        (string) $request->request->get('two_factor_code')
                    ));
                    $session->remove(self::SETUP_SESSION_KEY);
                    $this->addFlash('success', $this->trans('Two-step verification is on. Your code will be asked at each login.', [], 'Admin.Advparameters.Notification'));

                    return $this->redirectToProfile($employeeId);
                } catch (InvalidTwoFactorCodeException) {
                    $this->addFlash('error', $this->trans('This code is not valid. Check that the time of your phone is right, then type the new code.', [], 'Admin.Advparameters.Notification'));
                }
            }
        }

        $employee = $this->getEmployeeContext()->getEmployee();
        $provisioningUri = $totp->getProvisioningUri(
            (string) $this->getConfiguration()->get('PS_SHOP_NAME'),
            $employee->getEmail(),
            $setup['secret']
        );

        return $this->render('@PrestaShop/Admin/Configure/AdvancedParameters/Employee/two_factor_setup.html.twig', [
            'qrCode' => $qrCode->toSvgDataUri($provisioningUri),
            'secret' => trim(chunk_split($setup['secret'], 4, ' ')),
            'csrfTokenId' => self::CSRF_TOKEN_ID,
            'profileUrl' => $this->generateUrl('admin_employees_edit', ['employeeId' => $employeeId]),
            'layoutTitle' => $this->trans('Two-step verification', [], 'Admin.Advparameters.Feature'),
        ]);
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
                : $this->trans('Two-step verification is off for this employee. They can set it up again from their profile.', [], 'Admin.Advparameters.Notification')
            );
        } catch (EmployeeNotFoundException) {
            return $this->redirectToRoute('admin_employees_index');
        }

        return $this->redirectToProfile($employeeId);
    }

    private function redirectToProfile(int $employeeId): RedirectResponse
    {
        return $this->redirectToRoute('admin_employees_edit', ['employeeId' => $employeeId]);
    }
}

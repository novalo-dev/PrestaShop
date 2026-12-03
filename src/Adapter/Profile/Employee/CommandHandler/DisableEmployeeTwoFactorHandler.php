<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShop\PrestaShop\Adapter\Profile\Employee\CommandHandler;

use Doctrine\ORM\EntityManagerInterface;
use PrestaShop\PrestaShop\Core\CommandBus\Attributes\AsCommandHandler;
use PrestaShop\PrestaShop\Core\Domain\Employee\Command\DisableEmployeeTwoFactorCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\CommandHandler\DisableEmployeeTwoFactorHandlerInterface;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeNotFoundException;
use PrestaShopBundle\Entity\Employee\Employee;
use PrestaShopBundle\Entity\Repository\EmployeeRepository;

#[AsCommandHandler]
final class DisableEmployeeTwoFactorHandler implements DisableEmployeeTwoFactorHandlerInterface
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function handle(DisableEmployeeTwoFactorCommand $command): void
    {
        $employee = $this->employeeRepository->find($command->getEmployeeId()->getValue());
        if (!$employee instanceof Employee) {
            throw new EmployeeNotFoundException($command->getEmployeeId());
        }

        $employee
            ->setTwoFactorSecret(null)
            ->setTwoFactorLastStep(null)
        ;
        $this->entityManager->flush();
    }
}

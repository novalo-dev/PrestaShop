<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShop\PrestaShop\Adapter\Profile\Employee\CommandHandler;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PrestaShop\PrestaShop\Core\CommandBus\Attributes\AsCommandHandler;
use PrestaShop\PrestaShop\Core\Domain\Employee\Command\PostponeEmployeeTwoFactorReminderCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\CommandHandler\PostponeEmployeeTwoFactorReminderHandlerInterface;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeNotFoundException;
use PrestaShopBundle\Entity\Employee\Employee;
use PrestaShopBundle\Entity\Repository\EmployeeRepository;

#[AsCommandHandler]
final class PostponeEmployeeTwoFactorReminderHandler implements PostponeEmployeeTwoFactorReminderHandlerInterface
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function handle(PostponeEmployeeTwoFactorReminderCommand $command): void
    {
        $employee = $this->employeeRepository->find($command->getEmployeeId()->getValue());
        if (!$employee instanceof Employee) {
            throw new EmployeeNotFoundException($command->getEmployeeId());
        }

        $employee->setTwoFactorReminderAt(new DateTimeImmutable(sprintf('+%d days', $command->getDays())));
        $this->entityManager->flush();
    }
}

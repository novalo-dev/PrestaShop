<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShop\PrestaShop\Adapter\Profile\Employee\QueryHandler;

use PrestaShop\PrestaShop\Core\CommandBus\Attributes\AsQueryHandler;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeNotFoundException;
use PrestaShop\PrestaShop\Core\Domain\Employee\Query\GetEmployeeTwoFactorStatus;
use PrestaShop\PrestaShop\Core\Domain\Employee\QueryHandler\GetEmployeeTwoFactorStatusHandlerInterface;
use PrestaShopBundle\Entity\Employee\Employee;
use PrestaShopBundle\Entity\Repository\EmployeeRepository;

#[AsQueryHandler]
final class GetEmployeeTwoFactorStatusHandler implements GetEmployeeTwoFactorStatusHandlerInterface
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
    ) {
    }

    public function handle(GetEmployeeTwoFactorStatus $query): bool
    {
        $employee = $this->employeeRepository->find($query->getEmployeeId()->getValue());
        if (!$employee instanceof Employee) {
            throw new EmployeeNotFoundException($query->getEmployeeId());
        }

        return $employee->hasTwoFactorEnabled();
    }
}

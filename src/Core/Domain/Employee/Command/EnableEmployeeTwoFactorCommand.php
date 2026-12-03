<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShop\PrestaShop\Core\Domain\Employee\Command;

use PrestaShop\PrestaShop\Core\Domain\Employee\ValueObject\EmployeeId;

/**
 * Turns on the authenticator code at login for an employee. The code proves the employee's
 * app holds the secret before it is saved, so nobody is locked out by a mistyped scan.
 */
final class EnableEmployeeTwoFactorCommand
{
    private readonly EmployeeId $employeeId;

    public function __construct(
        int $employeeId,
        private readonly string $secret,
        private readonly string $code,
    ) {
        $this->employeeId = new EmployeeId($employeeId);
    }

    public function getEmployeeId(): EmployeeId
    {
        return $this->employeeId;
    }

    public function getSecret(): string
    {
        return $this->secret;
    }

    public function getCode(): string
    {
        return $this->code;
    }
}

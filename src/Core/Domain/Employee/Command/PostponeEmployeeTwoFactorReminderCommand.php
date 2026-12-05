<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShop\PrestaShop\Core\Domain\Employee\Command;

use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeConstraintException;
use PrestaShop\PrestaShop\Core\Domain\Employee\ValueObject\EmployeeId;

/**
 * Stops reminding an employee to turn on two-step verification for a few days.
 */
final class PostponeEmployeeTwoFactorReminderCommand
{
    /** The delays offered by the reminder, in days. */
    public const DELAYS = [1, 7, 30];

    private readonly EmployeeId $employeeId;

    public function __construct(
        int $employeeId,
        private readonly int $days,
    ) {
        if (!in_array($days, self::DELAYS, true)) {
            throw new EmployeeConstraintException(sprintf('The reminder cannot be postponed by %d days.', $days), EmployeeConstraintException::INVALID_TWO_FACTOR_REMINDER_DELAY);
        }
        $this->employeeId = new EmployeeId($employeeId);
    }

    public function getEmployeeId(): EmployeeId
    {
        return $this->employeeId;
    }

    public function getDays(): int
    {
        return $this->days;
    }
}

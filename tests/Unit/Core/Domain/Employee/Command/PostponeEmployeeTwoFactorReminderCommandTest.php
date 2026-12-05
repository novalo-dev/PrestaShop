<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tests\Unit\Core\Domain\Employee\Command;

use PHPUnit\Framework\TestCase;
use PrestaShop\PrestaShop\Core\Domain\Employee\Command\PostponeEmployeeTwoFactorReminderCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeConstraintException;

class PostponeEmployeeTwoFactorReminderCommandTest extends TestCase
{
    /**
     * @dataProvider getOfferedDelays
     */
    public function testAcceptsTheDelaysTheReminderOffers(int $days): void
    {
        $command = new PostponeEmployeeTwoFactorReminderCommand(1, $days);

        $this->assertSame($days, $command->getDays());
        $this->assertSame(1, $command->getEmployeeId()->getValue());
    }

    public static function getOfferedDelays(): iterable
    {
        yield [1];
        yield [7];
        yield [30];
    }

    /**
     * @dataProvider getOtherDelays
     */
    public function testRefusesAnyOtherDelay(int $days): void
    {
        $this->expectException(EmployeeConstraintException::class);
        $this->expectExceptionCode(EmployeeConstraintException::INVALID_TWO_FACTOR_REMINDER_DELAY);

        new PostponeEmployeeTwoFactorReminderCommand(1, $days);
    }

    public static function getOtherDelays(): iterable
    {
        yield [0];
        yield [-7];
        yield [365];
    }
}

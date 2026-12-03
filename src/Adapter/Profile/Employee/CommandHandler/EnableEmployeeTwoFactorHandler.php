<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShop\PrestaShop\Adapter\Profile\Employee\CommandHandler;

use Doctrine\ORM\EntityManagerInterface;
use PrestaShop\PrestaShop\Core\CommandBus\Attributes\AsCommandHandler;
use PrestaShop\PrestaShop\Core\Domain\Employee\Command\EnableEmployeeTwoFactorCommand;
use PrestaShop\PrestaShop\Core\Domain\Employee\CommandHandler\EnableEmployeeTwoFactorHandlerInterface;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\EmployeeNotFoundException;
use PrestaShop\PrestaShop\Core\Domain\Employee\Exception\InvalidTwoFactorCodeException;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\Totp;
use PrestaShop\PrestaShop\Core\Security\TwoFactor\TwoFactorSecretCipher;
use PrestaShopBundle\Entity\Employee\Employee;
use PrestaShopBundle\Entity\Repository\EmployeeRepository;

#[AsCommandHandler]
final class EnableEmployeeTwoFactorHandler implements EnableEmployeeTwoFactorHandlerInterface
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Totp $totp,
        private readonly TwoFactorSecretCipher $secretCipher,
    ) {
    }

    public function handle(EnableEmployeeTwoFactorCommand $command): void
    {
        $employee = $this->employeeRepository->find($command->getEmployeeId()->getValue());
        if (!$employee instanceof Employee) {
            throw new EmployeeNotFoundException($command->getEmployeeId());
        }

        $step = $this->totp->verify($command->getSecret(), $command->getCode(), time());
        if ($step === null) {
            throw new InvalidTwoFactorCodeException('The code does not match the secret.');
        }

        $employee
            ->setTwoFactorSecret($this->secretCipher->encrypt($command->getSecret()))
            // The confirmation code is spent: it cannot open a session afterwards.
            ->setTwoFactorLastStep($step)
        ;
        $this->entityManager->flush();
    }
}

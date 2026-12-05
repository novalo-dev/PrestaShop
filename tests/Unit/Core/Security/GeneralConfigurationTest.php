<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tests\Unit\Core\Security;

use PHPUnit\Framework\TestCase;
use PrestaShop\PrestaShop\Core\ConfigurationInterface;
use PrestaShop\PrestaShop\Core\Security\GeneralConfiguration;

class GeneralConfigurationTest extends TestCase
{
    public function testReadsTheTwoFactorReminderAsABoolean(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('get')->willReturnMap([
            ['PS_SECURITY_TOKEN', '1'],
            ['PS_TWO_FACTOR_REMINDER', '1'],
        ]);

        $this->assertSame(['token' => '1', 'two_factor_reminder' => true], (new GeneralConfiguration($configuration))->getConfiguration());
    }

    public function testSavesTheTwoFactorReminder(): void
    {
        $saved = [];
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('set')->willReturnCallback(function (string $key, $value) use (&$saved, $configuration) {
            $saved[$key] = $value;

            return $configuration;
        });

        $errors = (new GeneralConfiguration($configuration))->updateConfiguration(['token' => true, 'two_factor_reminder' => true]);

        $this->assertSame([], $errors);
        $this->assertSame(['PS_SECURITY_TOKEN' => true, 'PS_TWO_FACTOR_REMINDER' => true], $saved);
    }

    public function testKeepsTheReminderOffWhenTheFormDoesNotSendIt(): void
    {
        $saved = [];
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('set')->willReturnCallback(function (string $key, $value) use (&$saved, $configuration) {
            $saved[$key] = $value;

            return $configuration;
        });

        (new GeneralConfiguration($configuration))->updateConfiguration(['token' => true]);

        $this->assertFalse($saved['PS_TWO_FACTOR_REMINDER']);
    }
}

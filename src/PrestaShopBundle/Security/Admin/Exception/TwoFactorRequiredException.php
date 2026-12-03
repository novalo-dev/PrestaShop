<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Security\Admin\Exception;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * Stops a login whose password is right until the employee types the code of their
 * authenticator application, so that no session or legacy cookie exists before that.
 */
final class TwoFactorRequiredException extends AuthenticationException
{
    public function getMessageKey(): string
    {
        return 'The code of your authenticator application is required.';
    }
}

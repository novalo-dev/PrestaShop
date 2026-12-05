<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShopBundle\Form\Admin\Configure\AdvancedParameters\Employee;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The line of two-step verification under the password: its state and the button that opens
 * its popup. Nothing of it is submitted with the employee.
 */
final class EmployeeTwoFactorType extends AbstractType
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['enabled'] = $options['enabled'];
        $view->vars['own_profile'] = $options['own_profile'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'mapped' => false,
                'required' => false,
                'compound' => false,
                'enabled' => false,
                // The employee sets it up and turns it off; someone else only sees it and resets it.
                'own_profile' => false,
            ])
            ->setAllowedTypes('enabled', 'bool')
            ->setAllowedTypes('own_profile', 'bool')
        ;
    }

    public function getBlockPrefix(): string
    {
        return 'employee_two_factor';
    }
}

<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\Attribute\AsA2uiComponent;
use Hrabosh\A2uiBundle\Component\ComponentInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

#[AsA2uiComponent(catalogId: 'example.org:desk', name: 'Badge', template: 'badge.html.twig', description: 'Shows a reporting period.')]
final class Badge implements ComponentInterface
{
    public int $calls = 0;

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('period')->setAllowedTypes('period', 'int')->setAllowedValues('period', [7, 30]);
        $resolver->setInfo('period', 'Days to include');
        $resolver->setDefault('unit', 'NON_EXPORTED_DEFAULT')->setAllowedTypes('unit', 'string');
    }

    public function getContext(array $options): array
    {
        ++$this->calls;

        return ['days' => $options['period'], 'label' => '<Week>'];
    }
}

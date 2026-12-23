<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\Attribute\AsA2uiComponent;
use Hrabosh\A2uiBundle\Component\ComponentInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

#[AsA2uiComponent(catalogId: 'example.org:desk', name: 'Badge', template: 'badge.html.twig')]
final class Badge implements ComponentInterface
{
    public int $calls = 0;

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('period')->setAllowedTypes('period', 'int')->setAllowedValues('period', [7, 30]);
    }

    public function getContext(array $options): array
    {
        ++$this->calls;

        return ['days' => $options['period'], 'label' => '<Week>'];
    }
}

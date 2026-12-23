<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Unit;

use Hrabosh\A2uiBundle\Attribute\AsA2uiComponent;
use Hrabosh\A2uiBundle\DependencyInjection\RegisterComponentsPass;
use Hrabosh\A2uiBundle\Protocol\Surface;
use Hrabosh\A2uiBundle\Rendering\TreeBuilder;
use Hrabosh\A2uiBundle\Tests\Integration\Badge;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

final class RegistrationTest extends TestCase
{
    public function testRegisteredComponentsCannotReplaceBasicCatalog(): void
    {
        $container = new ContainerBuilder();
        $container->register('hrabosh_a2ui.tree_builder', TreeBuilder::class);
        $container->register('test.badge', Badge::class)->addTag(AsA2uiComponent::TAG, [
            'catalog' => Surface::BASIC, 'name' => 'Text', 'template' => 'badge.html.twig',
        ]);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid A2UI component registration');
        (new RegisterComponentsPass())->process($container);
    }

    public function testDuplicateRegistrationsFailDuringCompilation(): void
    {
        $container = new ContainerBuilder();
        $container->register('hrabosh_a2ui.tree_builder', TreeBuilder::class);
        foreach (['first', 'second'] as $name) {
            $container->register($name, Badge::class)->addTag(AsA2uiComponent::TAG, [
                'catalog' => 'example:desk', 'name' => 'Badge', 'template' => 'badge.html.twig',
            ]);
        }
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate A2UI component');
        (new RegisterComponentsPass())->process($container);
    }
}

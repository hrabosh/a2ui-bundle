<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle;

use Hrabosh\A2uiBundle\DependencyInjection\RegisterComponentsPass;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class HraboshA2uiBundle extends AbstractBundle
{
    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new RegisterComponentsPass());
    }

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->integerNode('max_bytes')->min(1)->max(1048576)->defaultValue(131072)->end()
                ->integerNode('max_components')->min(1)->max(512)->defaultValue(128)->end()
                ->integerNode('max_depth')->min(1)->max(48)->defaultValue(24)->end()
            ->end();
    }

    /** @param array<string, mixed> $config */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');
        $builder->getDefinition('hrabosh_a2ui.decoder')->setArguments([$config['max_bytes'], $config['max_components']]);
        $builder->getDefinition('hrabosh_a2ui.tree_builder')->setArguments([[], $config['max_depth']]);
    }
}

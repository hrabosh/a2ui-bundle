<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle;

use Hrabosh\A2uiBundle\AI\SurfaceGeneratorInterface;
use Hrabosh\A2uiBundle\AI\SymfonySurfaceGenerator;
use Hrabosh\A2uiBundle\DependencyInjection\RegisterComponentsPass;
use Hrabosh\A2uiBundle\DependencyInjection\RegisterDataSourcesPass;
use Hrabosh\A2uiBundle\Form\SurfaceFormFactory;
use Hrabosh\A2uiBundle\Form\SurfaceFormFactoryInterface;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class HraboshA2uiBundle extends AbstractBundle
{
    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new RegisterComponentsPass());
        $container->addCompilerPass(new RegisterDataSourcesPass());
    }

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('forms')->defaultFalse()->end()
                ->arrayNode('ai')
                    ->children()
                        ->stringNode('platform')->isRequired()->cannotBeEmpty()->end()
                        ->stringNode('model')->isRequired()->cannotBeEmpty()->end()
                    ->end()
                ->end()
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
        if (class_exists(TwigBundle::class)) {
            $container->import('../config/twig.php');
        }
        if ($config['forms']) {
            if (!interface_exists(FormFactoryInterface::class) || !interface_exists(CsrfTokenManagerInterface::class)
                || !class_exists(TwigBundle::class)) {
                throw new \LogicException('A2UI forms require symfony/form, symfony/security-csrf and symfony/twig-bundle.');
            }
            $builder->register('hrabosh_a2ui.forms', SurfaceFormFactory::class)->setArguments([
                new Reference('hrabosh_a2ui.decoder'), new Reference('hrabosh_a2ui.tree_builder'),
                new Reference('form.factory'), new Reference('twig'),
            ]);
            $builder->setAlias(SurfaceFormFactoryInterface::class, 'hrabosh_a2ui.forms')->setPublic(false);
        }
        if (isset($config['ai'])) {
            if (!interface_exists(PlatformInterface::class)) {
                throw new \LogicException('A2UI generation requires symfony/ai-platform.');
            }
            $ai = $config['ai'];
            if (!is_array($ai) || !is_string($ai['platform'] ?? null) || !is_string($ai['model'] ?? null)) {
                throw new \LogicException('Configure an AI platform service ID and model.');
            }
            $builder->register('hrabosh_a2ui.generator', SymfonySurfaceGenerator::class)->setArguments([
                new Reference($ai['platform']), $ai['model'], new Reference('hrabosh_a2ui.catalog'),
                new Reference('hrabosh_a2ui.decoder'), new Reference('hrabosh_a2ui.tree_builder'),
            ]);
            $builder->setAlias(SurfaceGeneratorInterface::class, 'hrabosh_a2ui.generator')->setPublic(false);
        }
        $builder->getDefinition('hrabosh_a2ui.catalog')->setArguments([[], $config['max_components']]);
        $builder->getDefinition('hrabosh_a2ui.decoder')->setArguments([$config['max_bytes'], $config['max_components']]);
        $builder->getDefinition('hrabosh_a2ui.tree_builder')->setArguments([[], $config['max_depth']]);
    }
}

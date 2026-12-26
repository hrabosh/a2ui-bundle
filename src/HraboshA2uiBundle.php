<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle;

use Hrabosh\A2uiBundle\AI\SurfaceGeneratorInterface;
use Hrabosh\A2uiBundle\AI\SymfonySurfaceGenerator;
use Hrabosh\A2uiBundle\DependencyInjection\ProfilerPass;
use Hrabosh\A2uiBundle\DependencyInjection\RegisterComponentsPass;
use Hrabosh\A2uiBundle\DependencyInjection\RegisterDataSourcesPass;
use Hrabosh\A2uiBundle\Doctrine\DoctrineViewStorage;
use Hrabosh\A2uiBundle\Form\SurfaceFormFactory;
use Hrabosh\A2uiBundle\Form\SurfaceFormFactoryInterface;
use Hrabosh\A2uiBundle\View\FilesystemViewStorage;
use Hrabosh\A2uiBundle\View\InMemoryViewStorage;
use Hrabosh\A2uiBundle\View\ViewStorageInterface;
use Hrabosh\A2uiBundle\View\ViewWorkspace;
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
        $container->addCompilerPass(new ProfilerPass(), priority: 100);
        $container->addCompilerPass(new RegisterComponentsPass());
        $container->addCompilerPass(new RegisterDataSourcesPass());
    }

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('storage')
                    ->children()
                        ->stringNode('adapter')->isRequired()->cannotBeEmpty()->end()
                        ->stringNode('directory')->defaultValue('%kernel.project_dir%/var/a2ui/views')->end()
                        ->stringNode('manager')->defaultValue('doctrine.orm.entity_manager')->end()
                        ->integerNode('max_views')->min(1)->defaultValue(100)->end()
                        ->integerNode('max_versions')->min(1)->defaultValue(20)->end()
                        ->integerNode('max_bytes')->min(1)->defaultValue(65536)->end()
                    ->end()
                ->end()
                ->booleanNode('forms')->defaultFalse()->end()
                ->arrayNode('ai')
                    ->children()
                        ->stringNode('budget')->cannotBeEmpty()->end()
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
        if (isset($config['storage'])) {
            $storage = $config['storage'];
            if (!is_array($storage) || !is_string($storage['adapter'] ?? null) || !is_string($storage['manager'] ?? null)) {
                throw new \LogicException('Invalid storage configuration.');
            }
            $adapter = $storage['adapter'];
            $limits = [$storage['max_views'], $storage['max_versions'], $storage['max_bytes']];
            $class = match ($adapter) {
                'memory' => InMemoryViewStorage::class,
                'filesystem' => FilesystemViewStorage::class,
                'doctrine' => DoctrineViewStorage::class,
                default => null,
            };
            if (null !== $class) {
                $arguments = match ($adapter) {
                    'doctrine' => [new Reference($storage['manager']), ...$limits],
                    'filesystem' => [$storage['directory'], ...$limits],
                    default => $limits,
                };
                $builder->register('hrabosh_a2ui.storage', $class)->setArguments($arguments);
                $adapter = 'hrabosh_a2ui.storage';
            }
            $builder->setAlias(ViewStorageInterface::class, $adapter)->setPublic(false);
            $builder->register(ViewWorkspace::class, ViewWorkspace::class)->setArguments([new Reference(ViewStorageInterface::class)]);
        }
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
                is_string($ai['budget'] ?? null) ? new Reference($ai['budget']) : null,
            ]);
            $builder->setAlias(SurfaceGeneratorInterface::class, 'hrabosh_a2ui.generator')->setPublic(false);
        }
        $bundles = $builder->hasParameter('kernel.bundles') ? $builder->getParameter('kernel.bundles') : [];
        if (is_array($bundles) && isset($bundles['MakerBundle'])) {
            foreach ([Maker\MakeSource::class, Maker\MakeComponent::class] as $maker) {
                $builder->register($maker, $maker)->addTag('maker.command');
            }
        }
        $builder->getDefinition('hrabosh_a2ui.catalog')->setArguments([[], $config['max_components']]);
        $builder->getDefinition('hrabosh_a2ui.decoder')->setArguments([$config['max_bytes'], $config['max_components']]);
        $builder->getDefinition('hrabosh_a2ui.tree_builder')->setArguments([[], $config['max_depth']]);
    }
}

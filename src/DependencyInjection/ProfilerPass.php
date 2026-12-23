<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\DependencyInjection;

use Hrabosh\A2uiBundle\Data\DataSourceRegistry;
use Hrabosh\A2uiBundle\Profiler\A2uiCollector;
use Hrabosh\A2uiBundle\Profiler\Activity;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/** @internal */
final class ProfilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has('profiler')) {
            return;
        }
        $container->register(Activity::class, Activity::class)->addTag('kernel.reset', ['method' => 'reset']);
        $activity = new Reference(Activity::class);
        $container->register(A2uiCollector::class, A2uiCollector::class)
            ->setArguments([$activity])
            ->addTag('data_collector', ['id' => 'a2ui', 'template' => '@HraboshA2ui/profiler.html.twig']);
        foreach ([DataSourceRegistry::class => 1, 'hrabosh_a2ui.renderer' => 3, 'hrabosh_a2ui.generator' => 6] as $service => $position) {
            if ($container->hasDefinition($service)) {
                $container->getDefinition($service)->setArgument($position, $activity);
            }
        }
    }
}

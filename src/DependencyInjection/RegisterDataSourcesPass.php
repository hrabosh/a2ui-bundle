<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\DependencyInjection;

use Hrabosh\A2uiBundle\Attribute\AsA2uiDataSource;
use Hrabosh\A2uiBundle\Data\DataSourceInterface;
use Hrabosh\A2uiBundle\Data\DataSourceRegistry;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Reference;

/** @internal */
final class RegisterDataSourcesPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $sources = [];
        foreach ($container->findTaggedServiceIds(AsA2uiDataSource::TAG, true) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            if (!is_a($class, DataSourceInterface::class, true)) {
                throw new InvalidArgumentException(sprintf('Service "%s" must implement %s.', $id, DataSourceInterface::class));
            }
            foreach ($tags as $tag) {
                $name = is_array($tag) ? ($tag['name'] ?? null) : null;
                if (!is_string($name) || !preg_match('/\A[a-z][a-z0-9_-]{0,63}\z/', $name)) {
                    throw new InvalidArgumentException(sprintf('Invalid A2UI data source name for "%s".', $id));
                }
                if (isset($sources[$name])) {
                    throw new InvalidArgumentException(sprintf('Duplicate A2UI data source "%s".', $name));
                }
                $sources[$name] = new ServiceClosureArgument(new Reference($id));
            }
        }

        ksort($sources);
        $container->getDefinition(DataSourceRegistry::class)->setArgument(0, $sources);
    }
}

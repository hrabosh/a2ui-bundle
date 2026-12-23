<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\DependencyInjection;

use Hrabosh\A2uiBundle\Attribute\AsA2uiComponent;
use Hrabosh\A2uiBundle\Component\ComponentInterface;
use Hrabosh\A2uiBundle\Component\RegisteredComponent;
use Hrabosh\A2uiBundle\Protocol\Surface;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Reference;

/** @internal Build the allowlist once, at container compilation. */
final class RegisterComponentsPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $catalogs = [];
        foreach ($container->findTaggedServiceIds(AsA2uiComponent::TAG, true) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            if (!is_a($class, ComponentInterface::class, true)) {
                throw new InvalidArgumentException(sprintf('Service "%s" must implement %s.', $id, ComponentInterface::class));
            }
            foreach ($tags as $tag) {
                if (!is_array($tag)) {
                    throw new InvalidArgumentException('Malformed A2UI component tag.');
                }
                $catalog = $tag['catalog'] ?? null;
                $name = $tag['name'] ?? null;
                $template = $tag['template'] ?? null;
                $description = $tag['description'] ?? '';
                if (!is_string($description) || !is_string($catalog) || is_numeric($catalog) || '' === trim($catalog) || Surface::BASIC === $catalog
                    || !is_string($name) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $name) || 'Surface' === $name
                    || !is_string($template) || '' === trim($template)) {
                    throw new InvalidArgumentException(sprintf('Invalid A2UI component registration for "%s".', $id));
                }
                if (isset($catalogs[$catalog][$name])) {
                    throw new InvalidArgumentException(sprintf('Duplicate A2UI component "%s" in "%s".', $name, $catalog));
                }
                $catalogs[$catalog][$name] = new Definition(RegisteredComponent::class, [
                    new ServiceClosureArgument(new Reference($id)),
                    $template,
                    $description,
                ]);
            }
        }

        ksort($catalogs);
        $container->getDefinition('hrabosh_a2ui.catalog')->setArgument(0, $catalogs);
        $container->getDefinition('hrabosh_a2ui.tree_builder')->setArgument(0, $catalogs);
    }
}

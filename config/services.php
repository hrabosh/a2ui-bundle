<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Hrabosh\A2uiBundle\Catalog\CatalogInterface;
use Hrabosh\A2uiBundle\Catalog\ComponentCatalog;
use Hrabosh\A2uiBundle\Data\DataSourceRegistry;
use Hrabosh\A2uiBundle\Protocol\SurfaceDecoder;
use Hrabosh\A2uiBundle\Rendering\TreeBuilder;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->set(DataSourceRegistry::class)->args([[]]);
    $services->set('hrabosh_a2ui.catalog', ComponentCatalog::class);
    $services->alias(CatalogInterface::class, 'hrabosh_a2ui.catalog');
    $services->set('hrabosh_a2ui.decoder', SurfaceDecoder::class);
    $services->set('hrabosh_a2ui.tree_builder', TreeBuilder::class);
};

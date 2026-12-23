<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Hrabosh\A2uiBundle\Protocol\SurfaceDecoder;
use Hrabosh\A2uiBundle\Rendering\TreeBuilder;
use Hrabosh\A2uiBundle\Rendering\TwigSurfaceRenderer;
use Hrabosh\A2uiBundle\SurfaceRendererInterface;
use Hrabosh\A2uiBundle\Twig\A2uiExtension;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->set('hrabosh_a2ui.decoder', SurfaceDecoder::class);
    $services->set('hrabosh_a2ui.tree_builder', TreeBuilder::class);
    $services->set('hrabosh_a2ui.renderer', TwigSurfaceRenderer::class)
        ->args([service('hrabosh_a2ui.decoder'), service('hrabosh_a2ui.tree_builder'), service('twig')])
        ->tag('twig.runtime');
    $services->alias(SurfaceRendererInterface::class, 'hrabosh_a2ui.renderer');
    $services->set('hrabosh_a2ui.twig_extension', A2uiExtension::class)->tag('twig.extension');
};

<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Rendering;

use Hrabosh\A2uiBundle\Protocol\SurfaceDecoder;
use Hrabosh\A2uiBundle\SurfaceRendererInterface;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;

/** @internal */
final readonly class TwigSurfaceRenderer implements SurfaceRendererInterface, RuntimeExtensionInterface
{
    public function __construct(
        private SurfaceDecoder $decoder,
        private TreeBuilder $builder,
        private Environment $twig,
    ) {
    }

    #[\Override]
    public function render(string $json): string
    {
        $surface = $this->decoder->decode($json);

        return $this->twig->render('@HraboshA2ui/surface.html.twig', [
            'surfaceId' => $surface->id,
            'node' => $this->builder->build($surface),
        ]);
    }
}

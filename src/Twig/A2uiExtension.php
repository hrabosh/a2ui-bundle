<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Twig;

use Hrabosh\A2uiBundle\Rendering\TwigSurfaceRenderer;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** @internal */
final class A2uiExtension extends AbstractExtension
{
    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('a2ui_surface', [TwigSurfaceRenderer::class, 'render'], ['is_safe' => ['html']]),
        ];
    }
}

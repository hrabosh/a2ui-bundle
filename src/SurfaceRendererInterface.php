<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle;

use Hrabosh\A2uiBundle\Exception\InvalidSurface;

interface SurfaceRendererInterface
{
    /**
     * Render a single createSurface message or a finite JSON array for one surface.
     *
     * @throws InvalidSurface when the payload is outside the supported profile
     */
    public function render(string $json): string;
}

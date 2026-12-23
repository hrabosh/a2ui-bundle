<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\AI;

interface SurfaceGeneratorInterface
{
    /**
     * Return a validated, inline createSurface JSON message.
     * With event names, require an interactive form containing an allowed button.
     *
     * @param list<string> $actions
     */
    public function generate(string $request, array $actions = []): string;
}

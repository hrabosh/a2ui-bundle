<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Rendering;

use Hrabosh\A2uiBundle\Component\RegisteredComponent;

/** @internal One validated node. Only the extension may supply a Twig template. */
final readonly class Node
{
    /**
     * @param array<string, mixed> $props
     * @param list<self> $children
     */
    public function __construct(
        public string $name,
        public array $props,
        public array $children = [],
        public ?RegisteredComponent $extension = null,
    ) {
    }
}

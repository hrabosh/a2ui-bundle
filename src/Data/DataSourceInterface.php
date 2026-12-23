<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Data;

interface DataSourceInterface
{
    /**
     * Authorize the current request and return a bounded, JSON-ready snapshot.
     * Implementations own the payload format and tenant isolation.
     *
     * @return array<string, mixed>
     */
    public function read(): array;
}

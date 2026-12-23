<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Catalog;

interface CatalogInterface
{
    /**
     * @param list<string> $actions trusted event names allowed for this request
     * @return list<array{protocolVersion: string, catalogId: string, components: array<string, array<string, mixed>>}>
     */
    public function catalogs(array $actions = []): array;

    /**
     * JSON Schema 2020-12 for one inline createSurface.
     *
     * @param list<string> $actions
     * @return array<string, mixed>
     */
    public function schema(array $actions = []): array;
}

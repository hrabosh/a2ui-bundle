<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Protocol;

/** @internal Final state of one finite message batch. */
final readonly class Surface
{
    public const string BASIC = 'https://a2ui.org/specification/v1_0/catalogs/basic/catalog.json';

    /** @param array<string, \stdClass> $components */
    public function __construct(
        public string $id,
        public array $components,
        public DataModel $model,
    ) {
    }
}

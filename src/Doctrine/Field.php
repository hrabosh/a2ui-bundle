<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Doctrine;

/** Opt in individual mapped scalar properties. No association traversal. */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class Field
{
    /** @param list<string> $aggregates */
    public function __construct(
        public bool $sortable = false,
        public bool $filterable = false,
        public bool $searchable = false,
        public bool $groupable = false,
        public array $aggregates = [],
        public ?string $permission = null,
        public bool $exposeToAi = true,
    ) {
        if (array_diff($aggregates, ['sum', 'avg', 'min', 'max'])) {
            throw new \InvalidArgumentException('Unsupported aggregate.');
        }
    }
}

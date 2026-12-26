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
        public ?string $label = null,
        public ?string $currency = null,
        public ?string $unit = null,
        public ?int $precision = null,
    ) {
        if ((null !== $currency && (null !== $unit || !preg_match('/\A[A-Z]{3}\z/', $currency)))
            || (null !== $precision && ($precision < 0 || $precision > 8))
            || (null !== $label && ('' === trim($label) || strlen($label) > 160))
            || (null !== $unit && ('' === trim($unit) || strlen($unit) > 32))) {
            throw new \InvalidArgumentException('Invalid display metadata.');
        }
        if (array_diff($aggregates, ['sum', 'avg', 'min', 'max'])) {
            throw new \InvalidArgumentException('Unsupported aggregate.');
        }
    }
}

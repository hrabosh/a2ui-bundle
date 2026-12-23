<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

/** An immutable revision. The application validates the definition against its catalog. */
final readonly class SavedView
{
    public function __construct(
        public string $id,
        public string $name,
        public int $revision,
        public string $definition,
        public string $updatedAt,
    ) {
    }

    public static function decode(mixed $row): self
    {
        if (!is_array($row) || !is_string($row['id'] ?? null) || !is_string($row['name'] ?? null)
            || !is_int($row['revision'] ?? null) || !is_string($row['definition'] ?? null) || !is_string($row['updatedAt'] ?? null)) {
            throw new \UnexpectedValueException('Invalid stored revision.');
        }

        return new self($row['id'], $row['name'], $row['revision'], $row['definition'], $row['updatedAt']);
    }
}

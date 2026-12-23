<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Data;

/** Only explicitly registered sources are addressable. Never cache snapshots across requests. */
final readonly class DataSourceRegistry
{
    /** @param array<string, \Closure(): DataSourceInterface> $sources */
    public function __construct(private array $sources)
    {
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->sources);
    }

    public function get(string $name): ?DataSourceInterface
    {
        return isset($this->sources[$name]) ? ($this->sources[$name])() : null;
    }
}

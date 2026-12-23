<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Data;

use Hrabosh\A2uiBundle\Profiler\Activity;

/** Only explicitly registered sources are addressable. Never cache snapshots across requests. */
final readonly class DataSourceRegistry
{
    /** @param array<string, \Closure(): DataSourceInterface> $sources */
    public function __construct(private array $sources, private ?Activity $activity = null)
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

    /**
     * Execute a registered source with optional profiling, while preserving the original service type in get().
     * @param array<array-key, mixed>|null $input
     * @return array<string, mixed>
     */
    public function execute(string $name, ?array $input = null): array
    {
        $source = $this->get($name) ?? throw new \OutOfBoundsException('Unknown source.');
        $start = hrtime(true);
        try {
            if (null !== $input && !$source instanceof QueryableSourceInterface) {
                throw new \InvalidArgumentException('Source does not support queries.');
            }

            return $result = null === $input ? $source->read() : $source->query($input);
        } finally {
            $rows = $result['rows'] ?? null;
            $this->activity?->source($name, null !== $input, $start, isset($result), is_array($rows) ? count($rows) : null);
        }
    }
}

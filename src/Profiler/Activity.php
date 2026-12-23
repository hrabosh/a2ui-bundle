<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Profiler;

use Hrabosh\A2uiBundle\Protocol\Surface;
use Symfony\Contracts\Service\ResetInterface;

/** Request-local, bounded metadata. No prompts, queries, component values, identities or exceptions.
 * @phpstan-type Entry array{type: string, label: string, ms: float, success: bool, input: ?int, output: ?int, rows: ?int}
 */
final class Activity implements ResetInterface
{
    /** @var list<Entry> */
    private array $events = [];

    public function generation(string $model, int $start, bool $success, ?int $input = null, ?int $output = null): void
    {
        $this->record('Generation', preg_match('/^[a-z0-9._:-]{1,100}$/iD', $model) ? $model : 'custom', $start, $success, $input, $output);
    }

    public function render(int $start, ?Surface $surface): void
    {
        $names = [];
        foreach ($surface->components ?? [] as $node) {
            $name = $node->component;
            if (is_string($name)) {
                $names[$name] = ($names[$name] ?? 0) + 1;
            }
        }
        $labels = [];
        foreach ($names as $name => $count) {
            $labels[] = $name . ' × ' . $count;
        }
        $this->record('Render', implode(', ', $labels), $start, null !== $surface);
    }

    public function source(string $source, bool $query, int $start, bool $success, ?int $rows): void
    {
        $this->record($query ? 'Query' : 'Read', $source, $start, $success, rows: $rows);
    }

    private function record(string $type, string $label, int $start, bool $success, ?int $input = null, ?int $output = null, ?int $rows = null): void
    {
        if (count($this->events) < 200) {
            $ms = round((hrtime(true) - $start) / 1e6, 3);
            $this->events[] = compact('type', 'label', 'ms', 'success', 'input', 'output', 'rows');
        }
    }

    /** @return list<Entry> */
    public function events(): array
    {
        return $this->events;
    }

    public function reset(): void
    {
        $this->events = [];
    }
}

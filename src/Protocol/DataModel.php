<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Protocol;

use Hrabosh\A2uiBundle\Exception\InvalidSurface;

/** @internal One surface's JSON data. Never traverse application objects. */
final class DataModel
{
    private \stdClass $root;

    public function __construct()
    {
        $this->root = new \stdClass();
    }

    public function update(string $path, mixed $value): void
    {
        if ('/' === $path) {
            if (!$value instanceof \stdClass) {
                throw new InvalidSurface('The data model root must be an object.');
            }

            $this->root = $value;

            return;
        }

        $parts = $this->segments($path);
        $key = array_pop($parts);
        $parent = $this->root;
        foreach ($parts as $part) {
            if (!property_exists($parent, $part)) {
                if (null === $value) {
                    return;
                }
                $parent->{$part} = new \stdClass();
            }
            $child = $parent->{$part};
            if (!$child instanceof \stdClass) {
                throw new InvalidSurface('Nested updates require object parents.');
            }
            $parent = $child;
        }

        if (null === $value) {
            unset($parent->{$key});
        } else {
            $parent->{$key} = $value;
        }
    }

    public function text(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        $current = $this->read($this->binding($value));
        if (!is_string($current)) {
            throw new InvalidSurface('Text must resolve to a string.');
        }

        return $current;
    }

    public function binding(mixed $value): string
    {
        if (!$value instanceof \stdClass || ['@path'] !== array_keys(get_object_vars($value))
            || !is_string($value->{'@path'})) {
            throw new InvalidSurface('Expected a single @path binding.');
        }

        $path = $value->{'@path'};
        $this->segments($path);

        return $path;
    }

    public function read(string $path): mixed
    {
        $current = $this->root;
        foreach ($this->segments($path) as $part) {
            if ($current instanceof \stdClass) {
                $current = $current->{$part} ?? null;
            } elseif (is_array($current) && array_is_list($current) && (string) (int) $part === $part) {
                $current = $current[(int) $part] ?? null;
            } else {
                throw new InvalidSurface('Unresolved data binding.');
            }
        }

        return $current;
    }

    /** @return non-empty-list<string> */
    private function segments(string $path): array
    {
        if (!str_starts_with($path, '/') || '/' === $path || strlen($path) > 1024
            || substr_count($path, '/') > 32 || str_contains($path, "\0") || preg_match('/~(?![01])/', $path)) {
            throw new InvalidSurface('Expected a bounded absolute JSON Pointer.');
        }

        return array_map(
            static fn (string $key): string => strtr($key, ['~1' => '/', '~0' => '~']),
            explode('/', substr($path, 1)),
        );
    }
}

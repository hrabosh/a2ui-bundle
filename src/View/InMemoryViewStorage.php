<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

final class InMemoryViewStorage extends AbstractViewStorage
{
    /** @var array<string, string> */
    private array $data = [];

    protected function access(string $key, ?\Closure $write): string
    {
        $value = $this->data[$key] ?? '[]';

        return null === $write ? $value : ($this->data[$key] = $write($value));
    }
}

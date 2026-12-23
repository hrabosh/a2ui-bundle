<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

/** Resolve only typed filter values. Never interpret text, SQL or PHP expressions. */
final readonly class ViewParameters
{
    public function __construct(private ViewContext $context, private \DateTimeImmutable $today)
    {
    }

    public function resolve(string $value): string
    {
        if (!str_starts_with($value, '@')) {
            return $value;
        }
        if ('@currentUser' === $value) {
            return $this->context->user;
        }
        if ('@currentBranch' === $value && null !== $this->context->branch) {
            return $this->context->branch;
        }
        if (!preg_match('/^@today([+-][0-9]{1,3}d)?$/D', $value, $match)) {
            throw new \InvalidArgumentException('Unknown or unavailable view parameter.');
        }
        $offset = (int) ($match[1] ?? 0);

        return $this->today->modify(sprintf('%+d days', $offset))->format('Y-m-d');
    }
}

<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

/** Construct from the authenticated principal and verified membership, never from a view. */
final readonly class ViewContext
{
    public function __construct(
        public string $tenant,
        public string $user,
        public ?string $branch = null,
    ) {
        if ('' === trim($tenant) || '' === trim($user)) {
            throw new \InvalidArgumentException('A user and tenant are required.');
        }
    }

    public function key(): string
    {
        return hash('sha256', json_encode([$this->tenant, $this->user], JSON_THROW_ON_ERROR));
    }
}

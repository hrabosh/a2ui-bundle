<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

/** All IDs, including the active team, must come from verified membership. */
final readonly class ViewContext
{
    public function __construct(
        public string $tenant,
        public string $user,
        public ?string $branch = null,
        public ?string $team = null,
        private Audience $audience = Audience::Personal,
    ) {
        if ('' === trim($tenant) || '' === trim($user) || (null !== $team && '' === trim($team))) {
            throw new \InvalidArgumentException('Valid membership IDs are required.');
        }
    }

    /** @internal Use ViewWorkspace for shared operations. */
    public function scope(Audience $audience): self
    {
        if (Audience::Personal !== $this->audience || (Audience::Team === $audience && null === $this->team)) {
            throw new ViewAccessDenied();
        }

        return new self($this->tenant, $this->user, $this->branch, $this->team, $audience);
    }

    public function key(): string
    {
        $parts = match ($this->audience) {
            Audience::Personal => [$this->tenant, $this->user],
            Audience::Team => [$this->tenant, 'team', $this->team ?? throw new ViewAccessDenied()],
            Audience::Organization => [$this->tenant, 'organization', null],
        };

        return hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR));
    }
}

<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Form;

/** An explicit user event. The application decides what, if anything, to execute. */
final readonly class SubmittedAction implements \JsonSerializable
{
    /** @param array<string, string|bool> $context */
    public function __construct(
        public string $name,
        public string $surfaceId,
        public string $sourceComponentId,
        public array $context,
        public \DateTimeImmutable $timestamp = new \DateTimeImmutable(),
    ) {
    }

    /** @return array<string, mixed> */
    #[\Override]
    public function jsonSerialize(): array
    {
        return ['version' => '1.0', 'action' => [
            'name' => $this->name,
            'surfaceId' => $this->surfaceId,
            'sourceComponentId' => $this->sourceComponentId,
            'timestamp' => $this->timestamp->format(\DateTimeInterface::RFC3339_EXTENDED),
            'context' => (object) $this->context,
        ]];
    }
}

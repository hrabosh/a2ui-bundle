<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Component;

use Symfony\Component\OptionsResolver\OptionsResolver;

interface ComponentInterface
{
    /** Declare and validate supported properties without performing I/O. */
    public function configureOptions(OptionsResolver $resolver): void;

    /**
     * Authorize access and load read-only data for this render.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function getContext(array $options): array;
}

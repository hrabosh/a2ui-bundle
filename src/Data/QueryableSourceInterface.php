<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Data;

interface QueryableSourceInterface extends DataSourceInterface
{
    /** @return array<string, mixed> */
    public function schema(): array;

    /**
     * @param array<array-key, mixed> $input
     * @return array<string, mixed>
     */
    public function query(array $input): array;
}

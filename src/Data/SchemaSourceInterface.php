<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Data;

/** Opt into schema-driven UI. read() returns ['schema' => $this->schema()] without rows. */
interface SchemaSourceInterface extends QueryableSourceInterface
{
    /** @return array<string, mixed> Authorized field metadata safe for the model. */
    public function aiSchema(): array;
}

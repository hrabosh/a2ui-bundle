<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Doctrine;

use Hrabosh\A2uiBundle\Data\SchemaSourceInterface;

/** Build a fresh authorized query for each operation, including in long-lived workers. */
abstract class DoctrineResource implements SchemaSourceInterface
{
    abstract protected function source(): DoctrineSource;

    final public function schema(): array
    {
        return $this->source()->schema();
    }

    final public function aiSchema(): array
    {
        return $this->source()->aiSchema();
    }

    final public function read(): array
    {
        return ['schema' => $this->schema()];
    }

    final public function query(array $input): array
    {
        return $this->source()->query($input);
    }
}

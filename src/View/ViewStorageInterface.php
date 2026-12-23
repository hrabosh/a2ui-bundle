<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

interface ViewStorageInterface
{
    /** @return list<SavedView> */
    public function list(ViewContext $context): array;

    public function find(ViewContext $context, string $id): ?SavedView;

    /** @return list<SavedView> Newest first. */
    public function history(ViewContext $context, string $id): array;

    /** Create with null ID and revision zero. Updates require the last observed revision. */
    public function save(ViewContext $context, string $name, string $definition, ?string $id = null, int $expectedRevision = 0): SavedView;

    public function delete(ViewContext $context, string $id, int $expectedRevision): void;
}

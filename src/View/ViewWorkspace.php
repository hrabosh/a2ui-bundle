<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

/** Authorize against the live membership and head. Keep ACL and definition in the same versioned write. */
final readonly class ViewWorkspace
{
    public function __construct(private ViewStorageInterface $storage)
    {
    }

    /** @return list<AccessibleView> */
    public function list(ViewContext $actor): array
    {
        $items = [];
        foreach (Audience::cases() as $audience) {
            if (Audience::Team === $audience && null === $actor->team) {
                continue;
            }
            foreach ($this->storage->list($actor->scope($audience)) as $row) {
                $items[] = $this->unpack($actor, $audience, $row);
            }
        }

        return $items;
    }

    /** @return list<AccessibleView> */
    public function history(ViewContext $actor, Audience $audience, string $id): array
    {
        $rows = $this->storage->history($actor->scope($audience), $id);
        if (!$rows) {
            return [];
        }
        $head = $this->unpack($actor, $audience, $rows[0]);
        // Read-only members receive the current definition, never old content.
        if (!$head->canEdit()) {
            return [$head];
        }

        return array_map(fn (SavedView $row): AccessibleView => $this->unpack($actor, $audience, $row, $head), $rows);
    }

    /** The caller validates the definition and decides which members may publish. */
    public function save(
        ViewContext $actor,
        Audience $audience,
        string $name,
        string $definition,
        ?string $id = null,
        int $expectedRevision = 0,
        ?bool $membersCanEdit = null,
    ): AccessibleView {
        $scope = $actor->scope($audience);
        if (Audience::Personal === $audience) {
            if ($membersCanEdit) {
                throw new ViewAccessDenied();
            }

            return $this->unpack($actor, $audience, $this->storage->save($scope, $name, $definition, $id, $expectedRevision));
        }
        $owner = $actor->key();
        if (null !== $id) {
            $row = $this->storage->find($scope, $id) ?? throw new ViewAccessDenied();
            $head = $this->unpack($actor, $audience, $row);
            if (!$head->canEdit() || (!$head->owner && null !== $membersCanEdit && $membersCanEdit !== $head->membersCanEdit)) {
                throw new ViewAccessDenied();
            }
            if ($row->revision !== $expectedRevision) {
                throw new RevisionConflict();
            }
            $owner = $this->envelope($row)['owner'];
            $membersCanEdit ??= $head->membersCanEdit;
        }
        $content = json_decode($definition, true, 28, JSON_THROW_ON_ERROR);
        if (!is_array($content)) {
            throw new \InvalidArgumentException('A JSON definition is required.');
        }
        $payload = json_encode(['owner' => $owner, 'edit' => $membersCanEdit ?? false, 'content' => $definition], JSON_THROW_ON_ERROR);

        return $this->unpack($actor, $audience, $this->storage->save($scope, $name, $payload, $id, $expectedRevision));
    }

    public function delete(ViewContext $actor, Audience $audience, string $id, int $expectedRevision): void
    {
        $scope = $actor->scope($audience);
        $row = $this->storage->find($scope, $id) ?? throw new ViewAccessDenied();
        if (!$this->unpack($actor, $audience, $row)->owner) {
            throw new ViewAccessDenied();
        }
        $this->storage->delete($scope, $id, $expectedRevision);
    }

    private function unpack(ViewContext $actor, Audience $audience, SavedView $row, ?AccessibleView $head = null): AccessibleView
    {
        if (Audience::Personal === $audience) {
            return new AccessibleView($row, $audience, true, false);
        }
        $entry = $this->envelope($row);
        $view = new SavedView($row->id, $row->name, $row->revision, $entry['content'], $row->updatedAt);

        return new AccessibleView($view, $audience, $head->owner ?? ($actor->key() === $entry['owner']), $head->membersCanEdit ?? $entry['edit']);
    }

    /** @return array{owner: string, edit: bool, content: string} */
    private function envelope(SavedView $row): array
    {
        $value = json_decode($row->definition, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($value) || !is_string($value['owner'] ?? null) || !is_bool($value['edit'] ?? null) || !is_string($value['content'] ?? null)) {
            throw new \UnexpectedValueException('Invalid shared view.');
        }

        return ['owner' => $value['owner'], 'edit' => $value['edit'], 'content' => $value['content']];
    }
}

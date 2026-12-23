<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

/** Adapters commit an owner's bounded collection atomically, including history and quotas. */
abstract class AbstractViewStorage implements ViewStorageInterface
{
    public function __construct(
        private readonly int $maxViews = 100,
        private readonly int $maxVersions = 20,
        private readonly int $maxBytes = 65536,
    ) {
        if (min($maxViews, $maxVersions, $maxBytes) < 1) {
            throw new \InvalidArgumentException('Positive limits required.');
        }
    }

    /** @param null|\Closure(string): string $write */
    abstract protected function access(string $key, ?\Closure $write): string;

    /** @return array<string, non-empty-list<SavedView>> */
    private function decode(string $json): array
    {
        $rows = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($rows)) {
            throw new \UnexpectedValueException('Invalid collection.');
        }
        $views = [];
        foreach ($rows as $id => $history) {
            if (!is_string($id) || !is_array($history) || !$history || !array_is_list($history)) {
                throw new \UnexpectedValueException('Invalid revision list.');
            }
            $views[$id] = array_map(SavedView::decode(...), $history);
        }

        return $views;
    }

    final public function list(ViewContext $context): array
    {
        return array_values(array_map(static fn (array $versions): SavedView => $versions[0], $this->decode($this->access($context->key(), null))));
    }

    final public function find(ViewContext $context, string $id): ?SavedView
    {
        return $this->history($context, $id)[0] ?? null;
    }

    final public function history(ViewContext $context, string $id): array
    {
        return $this->decode($this->access($context->key(), null))[$id] ?? [];
    }

    final public function save(ViewContext $context, string $name, string $definition, ?string $id = null, int $expectedRevision = 0): SavedView
    {
        $name = trim($name);
        if ('' === $name || mb_strlen($name) > 100 || strlen($definition) > $this->maxBytes
            || !is_array(json_decode($definition, true, 32, JSON_THROW_ON_ERROR))) {
            throw new \InvalidArgumentException('Invalid view name, JSON or size.');
        }
        $create = null === $id;
        $id ??= 'v_' . bin2hex(random_bytes(16));
        $result = $this->access($context->key(), function (string $json) use ($id, $name, $definition, $create, $expectedRevision): string {
            $views = $this->decode($json);
            $versions = $views[$id] ?? [];
            if ($create !== ([] === $versions) || ($versions[0]->revision ?? 0) !== $expectedRevision) {
                throw new RevisionConflict('Reload the latest version.');
            }
            if ($create && count($views) >= $this->maxViews) {
                throw new \OverflowException('View limit reached.');
            }
            $next = new SavedView($id, $name, $expectedRevision + 1, $definition, gmdate('c'));
            $views[$id] = array_slice([$next, ...$versions], 0, $this->maxVersions);

            return json_encode($views, JSON_THROW_ON_ERROR);
        });

        return $this->decode($result)[$id][0];
    }

    final public function delete(ViewContext $context, string $id, int $expectedRevision): void
    {
        $this->access($context->key(), function (string $json) use ($id, $expectedRevision): string {
            $views = $this->decode($json);
            if (($views[$id][0]->revision ?? null) !== $expectedRevision) {
                throw new RevisionConflict('Reload the latest version.');
            }
            unset($views[$id]);

            return json_encode($views, JSON_THROW_ON_ERROR);
        });
    }
}

<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Protocol;

use Hrabosh\A2uiBundle\Exception\InvalidSurface;

/** @internal Decode a snapshot without retaining state between renders. */
final readonly class SurfaceDecoder
{
    public function __construct(
        private int $maxBytes = 131072,
        private int $maxComponents = 128,
    ) {
    }

    public function decode(string $json, bool $inlineOnly = false): Surface
    {
        if (strlen($json) > $this->maxBytes) {
            throw new InvalidSurface('Surface payload is too large.');
        }

        try {
            $input = json_decode($json, false, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidSurface('Invalid surface JSON.', previous: $exception);
        }

        if ($inlineOnly && !$input instanceof \stdClass) {
            throw new InvalidSurface('Expected a single inline createSurface.');
        }

        $messages = is_array($input) ? $input : [$input];
        if ([] === $messages || count($messages) > 64) {
            throw new InvalidSurface('Expected between 1 and 64 messages.');
        }

        $id = null;
        $model = new DataModel();
        $components = [];
        foreach ($messages as $message) {
            if (!$message instanceof \stdClass || '1.0' !== ($message->version ?? null)
                || 2 !== count(get_object_vars($message))) {
                throw new InvalidSurface('Expected version 1.0 and one operation.');
            }

            if (null === $id) {
                [$id, $create] = $this->payload($message->createSurface ?? null, ['catalogId', 'components', 'dataModel']);
                if (Surface::BASIC !== ($create->catalogId ?? null)) {
                    throw new InvalidSurface('An explicit A2UI 1.0 Basic catalog is required.');
                }
                if (property_exists($create, 'dataModel')) {
                    $model->update('/', $create->dataModel);
                }
                if (property_exists($create, 'components')) {
                    $components = $this->index($create->components);
                }
            } elseif (isset($message->updateComponents)) {
                [, $update] = $this->payload($message->updateComponents, ['components'], $id);
                $components = array_replace($components, $this->index($update->components ?? null));
            } elseif (isset($message->updateDataModel)) {
                [, $update] = $this->payload($message->updateDataModel, ['path', 'value'], $id);
                $path = property_exists($update, 'path') ? $update->path : '/';
                if (!property_exists($update, 'value') || !is_string($path)) {
                    throw new InvalidSurface('Expected a value and an optional string path.');
                }
                $model->update($path, $update->value);
            } else {
                throw new InvalidSurface('Unsupported operation or duplicate createSurface.');
            }

            if (count($components) > $this->maxComponents) {
                throw new InvalidSurface('Too many components.');
            }
        }

        return new Surface($id, $components, $model);
    }

    /**
     * @param list<string> $optional
     * @return array{non-empty-string, \stdClass}
     */
    private function payload(mixed $payload, array $optional, ?string $expectedId = null): array
    {
        if (!$payload instanceof \stdClass || !is_string($payload->surfaceId ?? null)
            || '' === $payload->surfaceId || strlen($payload->surfaceId) > 128
            || (null !== $expectedId && $expectedId !== $payload->surfaceId)
            || [] !== array_diff(array_keys(get_object_vars($payload)), ['surfaceId', ...$optional])) {
            throw new InvalidSurface('Invalid operation, fields or surface ID.');
        }

        return [$payload->surfaceId, $payload];
    }

    /** @return array<string, \stdClass> */
    private function index(mixed $items): array
    {
        if (!is_array($items) || [] === $items || count($items) > $this->maxComponents) {
            throw new InvalidSurface('Expected a non-empty bounded component list.');
        }

        $indexed = [];
        foreach ($items as $item) {
            if (!$item instanceof \stdClass || !is_string($item->id ?? null)
                || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,127}\z/', $item->id)
                || isset($indexed[$item->id])) {
                throw new InvalidSurface('Invalid or duplicate component ID.');
            }
            $indexed[$item->id] = $item;
        }

        return $indexed;
    }
}

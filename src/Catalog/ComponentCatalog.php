<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Catalog;

use Hrabosh\A2uiBundle\Component\RegisteredComponent;
use Hrabosh\A2uiBundle\Protocol\Surface;

/** @internal */
final readonly class ComponentCatalog implements CatalogInterface
{
    /** @param array<string, array<string, RegisteredComponent>> $extensions */
    public function __construct(
        private array $extensions = [],
        private int $maxComponents = 128,
    ) {
    }

    #[\Override]
    public function catalogs(array $actions = []): array
    {
        $actions = self::actionNames($actions);
        $groups = [Surface::BASIC => BasicCatalog::definitions($actions)];
        foreach ($this->extensions as $catalog => $components) {
            foreach ($components as $name => $component) {
                $definition = OptionSchema::describe($component->options());
                if ('' !== $component->description) {
                    $definition['description'] = $component->description;
                }
                $groups[$catalog][$name] = $definition;
            }
        }

        $result = [];
        foreach ($groups as $catalog => $definitions) {
            $components = [];
            ksort($definitions);
            foreach ($definitions as $name => $definition) {
                $properties = $definition['properties'];
                $required = $definition['required'];
                if (!is_array($properties) || !is_array($required)) {
                    throw new \LogicException('Expected an object component definition.');
                }
                $definition['properties'] = [
                    'id' => ['type' => 'string', 'pattern' => BasicCatalog::ID],
                    'component' => ['const' => $name],
                    '@catalogId' => ['const' => $catalog],
                ] + $properties;
                $definition['required'] = ['id', 'component', ...$required];
                if (Surface::BASIC !== $catalog) {
                    $definition['required'][] = '@catalogId';
                }
                $components[$name] = $definition;
            }
            $result[] = ['protocolVersion' => '1.0', 'catalogId' => $catalog, 'components' => $components];
        }

        return $result;
    }

    #[\Override]
    public function schema(array $actions = []): array
    {
        $variants = [];
        foreach ($this->catalogs($actions) as $catalog) {
            array_push($variants, ...array_values($catalog['components']));
        }

        $surface = BasicCatalog::record([
            'surfaceId' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 128],
            'catalogId' => ['const' => Surface::BASIC],
            'components' => [
                'type' => 'array',
                'minItems' => 1,
                'maxItems' => $this->maxComponents,
                'items' => ['oneOf' => $variants],
                'contains' => ['properties' => ['id' => ['const' => 'root']]],
                'maxContains' => 1,
            ] + ([] === $actions ? [] : [
                'allOf' => [['contains' => ['properties' => ['component' => ['const' => 'Button']]]]],
            ]),
            'dataModel' => ['type' => 'object'],
        ], ['surfaceId', 'catalogId', 'components']);

        return ['$schema' => 'https://json-schema.org/draft/2020-12/schema'] + BasicCatalog::record([
            'version' => ['const' => '1.0'],
            'createSurface' => $surface,
        ], ['version', 'createSurface']);
    }

    /**
     * @param list<string> $actions
     * @return list<string>
     */
    public static function actionNames(array $actions): array
    {
        foreach ($actions as $name) {
            if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_.-]{0,127}\z/', $name)) {
                throw new \InvalidArgumentException('Invalid application event name.');
            }
        }

        return array_values(array_unique($actions));
    }
}

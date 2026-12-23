<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Catalog;

/** @internal Shared vocabulary for the server-side profile. */
final class BasicCatalog
{
    public const string ID = '^[A-Za-z_][A-Za-z0-9_]{0,127}$';
    public const array ALIGN = ['stretch', 'start', 'center', 'end'];
    public const array JUSTIFY = ['start', 'center', 'end', 'spaceBetween', 'spaceAround', 'spaceEvenly', 'stretch'];
    public const array DIRECTION = ['vertical', 'horizontal'];
    public const array AXIS = ['horizontal', 'vertical'];
    public const array TEXT = ['body', 'caption'];
    public const array INPUT = ['shortText', 'longText'];
    public const array BUTTON = ['default', 'primary', 'borderless'];

    /**
     * @param list<string> $actions
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(array $actions): array
    {
        $id = ['type' => 'string', 'pattern' => self::ID];
        $binding = self::record(['@path' => [
            'type' => 'string', 'pattern' => '^/(?:[^~]|~[01])+$', 'maxLength' => 1024,
        ]], ['@path']);
        $text = ['oneOf' => [['type' => 'string', 'maxLength' => 8192], $binding]];
        $layout = ['children' => ['type' => 'array', 'items' => $id, 'uniqueItems' => true], 'align' => ['enum' => self::ALIGN]];
        $definitions = [
            'Text' => self::record(['text' => $text, 'variant' => ['enum' => self::TEXT]], ['text']),
            'Card' => self::record(['child' => $id], ['child']),
            'Divider' => self::record(['axis' => ['enum' => self::AXIS]], []),
            'List' => self::record($layout + ['direction' => ['enum' => self::DIRECTION]], ['children']),
        ];
        foreach (['Column', 'Row'] as $name) {
            $definitions[$name] = self::record($layout + ['justify' => ['enum' => self::JUSTIFY]], ['children']);
        }
        if ([] === $actions) {
            return $definitions;
        }

        $field = ['label' => $text, 'value' => $binding];
        $definitions['CheckBox'] = self::record($field, ['label', 'value']);
        $definitions['TextField'] = self::record($field + [
            'variant' => ['enum' => self::INPUT], 'placeholder' => $text,
        ], ['label', 'value']);
        $event = self::record([
            'name' => ['enum' => $actions],
            'context' => [
                'type' => 'object',
                'propertyNames' => $id,
                'additionalProperties' => $binding,
            ],
        ], ['name']);
        $definitions['Button'] = self::record([
            'child' => $id,
            'variant' => ['enum' => self::BUTTON],
            'action' => self::record(['event' => $event], ['event']),
        ], ['child', 'action']);

        return $definitions;
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<string> $required
     * @return array{type: string, properties: array<string, mixed>, required: list<string>, additionalProperties: bool}
     */
    public static function record(array $properties, array $required): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => $required, 'additionalProperties' => false];
    }
}

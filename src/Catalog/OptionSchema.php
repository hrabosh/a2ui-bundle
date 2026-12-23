<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Catalog;

use Symfony\Component\OptionsResolver\Debug\OptionsResolverIntrospector;
use Symfony\Component\OptionsResolver\Exception\NoConfigurationException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @internal Never execute callbacks or export application defaults. */
final class OptionSchema
{
    private const array SCALAR = ['string', 'number', 'boolean'];

    /** @return array<string, mixed> */
    public static function describe(OptionsResolver $resolver): array
    {
        $inspector = new OptionsResolverIntrospector($resolver);
        $properties = [];
        $required = [];
        foreach ($resolver->getDefinedOptions() as $key) {
            if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $key)
                || in_array($key, ['id', 'component'], true)) {
                throw new \LogicException('A2UI options must use non-reserved scalar property names.');
            }

            $property = ['type' => self::types($inspector, $key)];
            $info = $resolver->getInfo($key);
            if (null !== $info) {
                $property['description'] = $info;
            }

            try {
                $values = $inspector->getAllowedValues($key);
                if ([] !== $values && array_all($values, static fn (mixed $v): bool => is_scalar($v)
                    && (!is_float($v) || is_finite($v)))) {
                    $property['enum'] = array_values($values);
                }
            } catch (NoConfigurationException) {
                // There is no finite allowlist.
            }
            if ($resolver->isRequired($key) && !$resolver->hasDefault($key)) {
                $required[] = $key;
            }
            $properties[$key] = $property;
        }

        return BasicCatalog::record($properties, $required);
    }

    /** @return string|list<string> */
    private static function types(OptionsResolverIntrospector $inspector, string $key): string|array
    {
        try {
            $allowed = $inspector->getAllowedTypes($key);
        } catch (NoConfigurationException) {
            return self::SCALAR;
        }

        $types = [];
        foreach ($allowed as $type) {
            $mapped = match ($type) {
                'int', 'integer' => 'integer',
                'bool', 'boolean' => 'boolean',
                'float', 'double' => 'number',
                'string' => 'string',
                default => null,
            };
            if (null === $mapped) {
                return self::SCALAR;
            }
            $types[$mapped] = $mapped;
        }

        return match (count($types)) {
            0 => self::SCALAR,
            1 => array_values($types)[0],
            default => array_values($types),
        };
    }
}

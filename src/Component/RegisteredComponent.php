<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Component;

use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Symfony\Component\OptionsResolver\Exception\InvalidArgumentException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @internal */
final readonly class RegisteredComponent
{
    /** @param \Closure(): ComponentInterface $factory */
    public function __construct(
        private \Closure $factory,
        public string $template,
        public string $description = '',
    ) {
    }

    public function options(): OptionsResolver
    {
        $resolver = new OptionsResolver();
        ($this->factory)()->configureOptions($resolver);

        return $resolver;
    }

    /**
     * @param array<array-key, mixed> $properties
     * @return array<string, mixed>
     */
    public function resolve(array $properties): array
    {
        foreach ($properties as $key => $value) {
            if (!is_string($key) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $key)
                || !is_scalar($value) || (is_float($value) && !is_finite($value))) {
                throw new InvalidSurface('Custom properties must be named scalar values.');
            }
        }

        $resolver = $this->options();
        try {
            $options = $resolver->resolve($properties);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidSurface('Invalid custom component properties.', previous: $exception);
        }

        $named = [];
        foreach ($options as $key => $value) {
            if (!is_string($key)) {
                throw new \LogicException('A2UI option names must be strings.');
            }
            $named[$key] = $value;
        }

        return $named;
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function context(array $options): array
    {
        return ($this->factory)()->getContext($options);
    }
}

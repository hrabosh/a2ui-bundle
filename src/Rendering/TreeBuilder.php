<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Rendering;

use Hrabosh\A2uiBundle\Catalog\BasicCatalog;
use Hrabosh\A2uiBundle\Component\RegisteredComponent;
use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Hrabosh\A2uiBundle\Form\FormPlan;
use Hrabosh\A2uiBundle\Protocol\Surface;

/** @internal Validate the complete tree before Twig or application lookups run. */
final readonly class TreeBuilder
{
    /** @param array<string, array<string, RegisteredComponent>> $catalogs */
    public function __construct(
        private array $catalogs = [],
        private int $maxDepth = 24,
    ) {
    }

    public function build(Surface $surface, ?FormPlan $form = null): Node
    {
        $seen = [];
        $root = $this->visit($surface, 'root', $seen, 1, $form);
        if (count($seen) !== count($surface->components)) {
            throw new InvalidSurface('The final tree contains unreachable components.');
        }

        $form?->verify();

        return $root;
    }

    /** @param array<string, true> $seen */
    private function visit(Surface $surface, mixed $id, array &$seen, int $depth, ?FormPlan $form): Node
    {
        if (!is_string($id) || !isset($surface->components[$id])) {
            throw new InvalidSurface('Missing or invalid component reference.');
        }
        if ($depth > $this->maxDepth || isset($seen[$id])) {
            throw new InvalidSurface('Excessive nesting, cycle or shared child.');
        }
        $seen[$id] = true;

        $props = get_object_vars($surface->components[$id]);
        $name = $props['component'] ?? null;
        $catalog = array_key_exists('@catalogId', $props) ? $props['@catalogId'] : Surface::BASIC;
        unset($props['id'], $props['component'], $props['@catalogId']);
        if (!is_string($name) || !is_string($catalog)) {
            throw new InvalidSurface('Expected a component name and catalog ID.');
        }

        if (Surface::BASIC !== $catalog) {
            $extension = $this->catalogs[$catalog][$name] ?? throw new InvalidSurface('Unregistered custom component.');

            return new Node($name, $extension->resolve($props), extension: $extension);
        }

        $children = [];
        switch ($name) {
            case 'TextField':
            case 'CheckBox':
                return ($form ?? throw new InvalidSurface('Inputs require an interactive surface.'))
                    ->field($id, $name, $props, $surface->model);
            case 'Button':
                if (null === $form) {
                    throw new InvalidSurface('Buttons require an interactive surface.');
                }
                $label = $this->visit($surface, $props['child'] ?? null, $seen, $depth + 1, $form);

                return $form->button($id, $props, $label, $surface->model);
            case 'Text':
                $text = $surface->model->text($props['text'] ?? null);
                if (strlen($text) > 8192) {
                    throw new InvalidSurface('Resolved text exceeds 8192 bytes.');
                }
                $values = [
                    'text' => $text,
                    'variant' => $this->choice($props, 'variant', BasicCatalog::TEXT),
                ];
                unset($props['text']);
                break;
            case 'Card':
                $children = [$props['child'] ?? null];
                unset($props['child']);
                $values = [];
                break;
            case 'Divider':
                $values = ['axis' => $this->choice($props, 'axis', BasicCatalog::AXIS)];
                break;
            case 'Row':
            case 'Column':
            case 'List':
                $children = $props['children'] ?? null;
                if (!is_array($children) || !array_is_list($children)) {
                    throw new InvalidSurface('Expected an array of child IDs.');
                }
                unset($props['children']);
                $values = ['align' => $this->choice($props, 'align', BasicCatalog::ALIGN)];
                if ('List' === $name) {
                    $values['direction'] = $this->choice($props, 'direction', BasicCatalog::DIRECTION);
                } else {
                    $values['justify'] = $this->choice($props, 'justify', BasicCatalog::JUSTIFY);
                }
                break;
            default:
                throw new InvalidSurface('Unsupported Basic component.');
        }

        if ([] !== $props) {
            throw new InvalidSurface('Unsupported Basic component property.');
        }

        $nodes = [];
        foreach ($children as $child) {
            $nodes[] = $this->visit($surface, $child, $seen, $depth + 1, $form);
        }

        return new Node($name, $values, $nodes);
    }

    /**
     * @param array<array-key, mixed> $props
     * @param non-empty-list<string> $choices
     */
    private function choice(array &$props, string $key, array $choices): string
    {
        $value = array_key_exists($key, $props) ? $props[$key] : $choices[0];
        unset($props[$key]);
        if (!is_string($value) || !in_array($value, $choices, true)) {
            throw new InvalidSurface(sprintf('Unsupported "%s" value.', $key));
        }

        return $value;
    }
}

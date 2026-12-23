<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Form;

use Hrabosh\A2uiBundle\Catalog\BasicCatalog;
use Hrabosh\A2uiBundle\Catalog\ComponentCatalog;
use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Hrabosh\A2uiBundle\Protocol\DataModel;
use Hrabosh\A2uiBundle\Rendering\Node;

/**
 * @internal Per-render plan. No form service or HTTP request is needed to validate a proposed surface.
 * @phpstan-type Field array{key: string, type: string, label: string, value: string|bool, placeholder: string}
 * @phpstan-type Button array{id: string, label: string, variant: string, name: string, context: array<string, string>}
 */
final class FormPlan
{
    /** @var array<string, Field> keyed by binding path */
    public private(set) array $fields = [];

    /** @var array<string, Button> keyed by form field name */
    public private(set) array $buttons = [];

    /** @var list<string> */
    private readonly array $actions;

    /** @param list<string> $actions */
    public function __construct(array $actions)
    {
        $this->actions = ComponentCatalog::actionNames($actions);
        if ([] === $this->actions) {
            throw new \InvalidArgumentException('Interactive surfaces require explicit event names.');
        }
    }

    /** @param array<array-key, mixed> $props */
    public function field(string $id, string $kind, array $props, DataModel $model): Node
    {
        $checkbox = 'CheckBox' === $kind;
        $keys = $checkbox ? ['value', 'label'] : ['value', 'label', 'variant', 'placeholder'];
        $path = $model->binding($props['value'] ?? null);
        $value = $model->read($path);
        $label = $model->text($props['label'] ?? null);
        $type = array_key_exists('variant', $props) ? $props['variant'] : 'shortText';
        $placeholder = array_key_exists('placeholder', $props) ? $model->text($props['placeholder']) : '';
        if ([] !== array_diff(array_keys($props), $keys) || isset($this->fields[$path])
            || !in_array($type, BasicCatalog::INPUT, true) || '' === trim($label)
            || strlen($label) > 512 || strlen($placeholder) > 512
            || ($checkbox ? !is_bool($value) : (!is_string($value) || strlen($value) > 8192))) {
            throw new InvalidSurface('Invalid field, initial value or duplicate input binding.');
        }

        $key = 'input_' . $id;
        $this->fields[$path] = [
            'key' => $key, 'type' => $checkbox ? 'checkbox' : $type,
            'label' => $label, 'value' => $value, 'placeholder' => $placeholder,
        ];

        return new Node($kind, ['key' => $key]);
    }

    /** @param array<array-key, mixed> $props */
    public function button(string $id, array $props, Node $child, DataModel $model): Node
    {
        $action = $props['action'] ?? null;
        $variant = array_key_exists('variant', $props) ? $props['variant'] : 'default';
        $label = $child->props['text'] ?? null;
        if ('Text' !== $child->name || null !== $child->extension || !is_string($label)
            || '' === trim($label) || strlen($label) > 512
            || [] !== array_diff(array_keys($props), ['action', 'child', 'variant'])
            || !in_array($variant, BasicCatalog::BUTTON, true)
            || !$action instanceof \stdClass || ['event'] !== array_keys(get_object_vars($action))
            || !$action->event instanceof \stdClass) {
            throw new InvalidSurface('A button needs a Text child and one event.');
        }

        $event = $action->event;
        $name = $event->name ?? null;
        $context = property_exists($event, 'context') ? $event->context : new \stdClass();
        if (!in_array($name, $this->actions, true) || !$context instanceof \stdClass
            || [] !== array_diff(array_keys(get_object_vars($event)), ['name', 'context'])) {
            throw new InvalidSurface('Invalid event or action outside the allowlist.');
        }

        $bindings = [];
        foreach (get_object_vars($context) as $parameter => $binding) {
            if (!is_string($parameter) || !preg_match('/' . BasicCatalog::ID . '/D', $parameter)) {
                throw new InvalidSurface('Invalid action parameter.');
            }
            $bindings[$parameter] = $model->binding($binding);
        }

        $key = 'submit_' . $id;
        $this->buttons[$key] = [
            'id' => $id, 'name' => $name, 'variant' => $variant, 'label' => $label, 'context' => $bindings,
        ];

        return new Node('Button', ['key' => $key]);
    }

    public function verify(): void
    {
        if ([] === $this->buttons) {
            throw new InvalidSurface('Interactive surfaces require a submit button.');
        }
        foreach ($this->buttons as $button) {
            foreach ($button['context'] as $path) {
                if (!isset($this->fields[$path])) {
                    throw new InvalidSurface('Only visible input bindings can enter an action context.');
                }
            }
        }
    }
}

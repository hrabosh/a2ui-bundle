<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Form;

use Hrabosh\A2uiBundle\Protocol\SurfaceDecoder;
use Hrabosh\A2uiBundle\Rendering\TreeBuilder;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormFactoryInterface;
use Twig\Environment;

/** @internal */
final readonly class SurfaceFormFactory implements SurfaceFormFactoryInterface
{
    public function __construct(
        private SurfaceDecoder $decoder,
        private TreeBuilder $builder,
        private FormFactoryInterface $forms,
        private Environment $twig,
    ) {
    }

    #[\Override]
    public function create(string $json, array $actions, string $scope): SurfaceForm
    {
        if ('' === trim($scope)) {
            throw new \InvalidArgumentException('A server-controlled form scope is required.');
        }

        $surface = $this->decoder->decode($json);
        $plan = new FormPlan($actions);
        $root = $this->builder->build($surface, $plan);
        $identity = hash('sha256', json_encode([$scope, $json, $actions], JSON_THROW_ON_ERROR));
        $form = $this->forms->createNamedBuilder('a2ui_' . substr($identity, 0, 24), FormType::class, null, [
            'method' => 'POST',
            'csrf_protection' => true,
            'csrf_token_id' => 'a2ui_' . $identity,
            'csrf_field_name' => '_token',
            'translation_domain' => false,
        ]);

        foreach ($plan->fields as $field) {
            $type = match ($field['type']) {
                'checkbox' => CheckboxType::class,
                'longText' => TextareaType::class,
                default => TextType::class,
            };
            $options = ['label' => $field['label'], 'data' => $field['value'], 'mapped' => false, 'required' => false];
            if (CheckboxType::class !== $type) {
                $options['trim'] = false;
                $options['attr'] = ['placeholder' => $field['placeholder'], 'maxlength' => 8192];
            }
            $form->add($field['key'], $type, $options);
        }
        foreach ($plan->buttons as $key => $button) {
            $form->add($key, SubmitType::class, [
                'label' => $button['label'],
                'attr' => ['class' => 'a2ui-button a2ui-' . $button['variant']],
            ]);
        }

        // Enforce the wire shape even in applications without the Validator component.
        $form->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event) use ($plan): void {
            $data = $event->getData();
            if (!is_array($data) || !self::validSubmission($plan, $data)) {
                $event->getForm()->addError(new FormError('Invalid A2UI submission.'));
                $event->setData([]);
            }
        }, 256);

        return new SurfaceForm($surface->id, $root, $plan, $form->getForm(), $this->twig);
    }

    /** @param array<array-key, mixed> $data */
    private static function validSubmission(FormPlan $plan, array $data): bool
    {
        unset($data['_token']);
        foreach ($plan->fields as $field) {
            $key = $field['key'];
            if ('checkbox' === $field['type']) {
                if (array_key_exists($key, $data) && '1' !== $data[$key]) {
                    return false;
                }
            } elseif (!is_string($data[$key] ?? null) || strlen($data[$key]) > 8192 || !preg_match('//u', $data[$key])) {
                return false;
            }
            unset($data[$key]);
        }

        return 1 === count($data) && isset($plan->buttons[array_key_first($data)]) && is_string(reset($data));
    }
}

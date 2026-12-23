<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Form;

use Hrabosh\A2uiBundle\Rendering\Node;
use Symfony\Component\Form\ClickableInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;

final readonly class SurfaceForm
{
    /** @internal Construct through SurfaceFormFactoryInterface. */
    public function __construct(
        private string $surfaceId,
        private Node $root,
        private FormPlan $plan,
        private FormInterface $form,
        private Environment $twig,
    ) {
    }

    public function render(): string
    {
        return $this->twig->render('@HraboshA2ui/form.html.twig', [
            'surfaceId' => $this->surfaceId, 'node' => $this->root, 'form' => $this->form->createView(),
        ]);
    }

    public function isSubmitted(): bool
    {
        return $this->form->isSubmitted();
    }

    public function handleRequest(Request $request): ?SubmittedAction
    {
        if (!$request->isMethod('POST')) {
            return null;
        }
        $this->form->handleRequest($request);
        if (!$this->form->isSubmitted() || !$this->form->isValid() || [] !== $this->form->getExtraData()) {
            return null;
        }

        foreach ($this->plan->buttons as $key => $button) {
            $control = $this->form->get($key);
            if (!$control instanceof ClickableInterface || !$control->isClicked()) {
                continue;
            }

            $context = [];
            foreach ($button['context'] as $name => $path) {
                $field = $this->plan->fields[$path];
                $value = $this->form->get($field['key'])->getData();
                if (null === $value && 'checkbox' !== $field['type']) {
                    $value = '';
                }
                if (!is_string($value) && !is_bool($value)) {
                    throw new \LogicException('Unexpected transformed A2UI field type.');
                }
                $context[$name] = $value;
            }

            return new SubmittedAction($button['name'], $this->surfaceId, $button['id'], $context);
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\AI;

use Hrabosh\A2uiBundle\Catalog\CatalogInterface;
use Hrabosh\A2uiBundle\Form\FormPlan;
use Hrabosh\A2uiBundle\Protocol\SurfaceDecoder;
use Hrabosh\A2uiBundle\Rendering\TreeBuilder;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\PlatformInterface;

/** @internal */
final readonly class SymfonySurfaceGenerator implements SurfaceGeneratorInterface
{
    private const string SYSTEM = <<<'PROMPT'
        Return exactly one A2UI 1.0 createSurface JSON object. No Markdown, code fence or explanation.
        Follow the supplied JSON Schema. Use a flat list of unique components connected by ID.
        Set the root ID to "root". Every other node must have exactly one parent and be reachable.
        Only bind to initialized values using absolute @path pointers. Use supplied custom components
        for application data. Never invent business values or request passwords, secrets or payment details.
        PROMPT;

    private const string FORM = <<<'PROMPT'
        Include a Button with a Text child and one allowed action.event. Only use TextField bound to
        a string and CheckBox bound to a boolean as inputs. Use separate paths for each input.
        Map event.context keys to visible input bindings only. Put no literal values in event.context.
        PROMPT;

    public function __construct(
        private PlatformInterface $platform,
        private string $model,
        private CatalogInterface $catalog,
        private SurfaceDecoder $decoder,
        private TreeBuilder $builder,
        private ?GenerationBudget $budget = null,
    ) {
    }

    #[\Override]
    public function generate(string $request, array $actions = []): string
    {
        if ('' === trim($request) || '' === $this->model) {
            throw new \InvalidArgumentException('A request and model are required.');
        }

        $schema = json_encode($this->catalog->schema($actions), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $instructions = self::SYSTEM . ([] === $actions ? '' : "\n" . self::FORM) . "\n" . $schema;
        $messages = new MessageBag(Message::forSystem($instructions), Message::ofUser($request));
        $settle = $this->budget?->reserve(strlen($instructions) + strlen($request) + 256);
        try {
            $options = null === $this->budget ? [] : ['max_tokens' => $this->budget->maxOutput];
            $json = $this->platform->invoke($this->model, $messages, $options)->asText();
        } finally {
            // Provider-independent platforms do not guarantee usage metadata.
            if (null !== $settle) {
                $settle(null, null);
            }
        }

        // No Twig, getContext(), handlers or follow-up calls while validating model output.
        $surface = $this->decoder->decode($json, inlineOnly: true);
        $this->builder->build($surface, [] === $actions ? null : new FormPlan($actions));

        return $json;
    }
}

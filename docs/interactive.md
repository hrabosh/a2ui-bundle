# Catalogs, Symfony AI and interactive views

Start with the [installation guide](index.md#installation). The catalog is always available. Generation and forms can be enabled separately. For a working example, run the [offline demo](../README.md#try-it-locally) and inspect [FeedbackKernel](../examples/FeedbackKernel.php).

## Export the component catalog

Inject `Hrabosh\A2uiBundle\Catalog\CatalogInterface`. Pass the event names the current user may request. Omit the list to describe a read-only surface.

```php
$events = ['feedback.preview', 'feedback.cancel'];
$catalogs = $catalog->catalogs($events);
$schema = $catalog->schema($events);
$json = json_encode($schema, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
```

- `catalogs()` returns the supported Basic definitions and one A2UI catalog per application catalog ID.
- `schema()` describes **one inline createSurface** in JSON Schema Draft 2020-12. Its component choices reflect the registered services. An interactive schema requires a button and restricts event names to your list.
- [Custom components](index.md#application-components) supply their description via `#[AsA2uiComponent]`. Required options, scalar types, finite lists of allowed scalar values and `setInfo()` descriptions come from `configureOptions()`. Reserve `id` and `component`. Use simple option names like `days` or `show_total`.
- A schema cannot express every OptionsResolver callback, tree invariant, pointer type or byte limit. The runtime validates these separately. Defaults, template paths and `getContext()` results are omitted. Generating the schema can instantiate components to read option definitions.

Every registered component's metadata may go to the configured provider. Keep private data out of descriptions and allowed values. The event list does not filter registered components. Enforce access to application data on every render.

## Configure generation

Install the platform and configure your provider in the application. For example, to use the 0.15 line, run

```sh
composer require 'symfony/ai-platform:^0.15'
```

Supply an existing `Symfony\AI\Platform\PlatformInterface` service, for example one registered by your application's Symfony AI bundle. Replace both example values below. The A2UI bundle does not register a provider or handle credentials.

```yaml
# config/packages/hrabosh_a2ui.yaml
hrabosh_a2ui:
    ai:
        platform: 'app.my_ai_platform'
        model: 'my-chat-model'
```

Inject `Hrabosh\A2uiBundle\AI\SurfaceGeneratorInterface`. The adapter sends the schema in the system message and the request in a separate user message. It calls `invoke()` once and expects `asText()` to return plain JSON. This works independently of provider-specific structured output APIs. The bundle does not negotiate native schema enforcement.

```php
// Read-only. Pass the validated JSON to SurfaceRendererInterface.
$snapshot = $generator->generate('Create a card welcoming a new team member.');
$html = $renderer->render($snapshot);

// Interactive. Store this JSON server-side for the current actor and flow.
$events = ['feedback.preview', 'feedback.cancel'];
$snapshot = $generator->generate(
    'Ask for a note and a reply checkbox. Preview includes message and reply. Cancel has no context.',
    $events,
);
```

Malformed JSON, unsupported components, invalid options and disallowed events raise `Hrabosh\A2uiBundle\Exception\InvalidSurface`. Generation performs structural validation without rendering or dispatching anything. Provider failures propagate to the caller. Apply rate limits, timeouts and a fallback in the application. Never render a raw provider response as HTML. Validate that the requested task actually matches the accepted view.

## Handle a form

Install the dependencies and merge this configuration into the existing package configuration. You can omit `ai` entirely when using a stored snapshot.

```sh
composer require symfony/form symfony/security-csrf symfony/twig-bundle
```

```yaml
framework:
    form: true
    session: true
    csrf_protection: true

hrabosh_a2ui:
    forms: true
```

Inject `Hrabosh\A2uiBundle\Form\SurfaceFormFactoryInterface`. Create the form on both GET and POST using the **same server-held JSON bytes, ordered event list and scope**. Derive a unique scope from trusted tenant, user, flow and revision identifiers. Check access and current permissions first. Expire the flow if permissions or the revision changed. Avoid generating a new snapshot on POST or accepting the snapshot from a hidden field.

```php
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

// Inside a controller, with $snapshot, $events and $scope loaded from trusted state.
$form = $forms->create($snapshot, $events, $scope);
$action = $form->handleRequest($request);

if (null === $action) {
    return new Response($form->render(), $request->isMethod('POST') ? 422 : 200);
}

// The demo simply returns the event for inspection.
return new JsonResponse($action);
```

`render()` produces the complete form including its CSRF field. Place it in an HTML body outside any other form. It submits to the current URL. `handleRequest()` returns `null` on GET, an unrelated form or an invalid submission. `isSubmitted()` distinguishes a submitted form from one that has not been submitted. On success a `Hrabosh\A2uiBundle\Form\SubmittedAction` carries the selected event. For example, submit [feedback.json](../examples/feedback.json) with Preview selected.

```json
{
  "version": "1.0",
  "action": {
    "name": "feedback.preview",
    "surfaceId": "workshop",
    "sourceComponentId": "preview",
    "timestamp": "2026-12-01T10:00:00.000+00:00",
    "context": {"message": "More examples, please.", "reply": true}
  }
}
```

Cancel yields `feedback.cancel` with an empty context object. A POST requires a valid Symfony CSRF token and exactly one known button. The token ID depends on the scope, JSON and allowed event list. The event contains only the clicked button's mapped fields.

| Control | Supported contract |
| --- | --- |
| `TextField` | Nonempty label, optional placeholder, `shortText` or `longText`. Bind `value` to an initialized string via `{"@path":"/feedback/note"}`. Up to 8192 UTF-8 bytes. |
| `CheckBox` | Nonempty label and `value` bound to an initialized boolean. An unchecked box yields `false`. |
| `Button` | One Basic `Text` child, `default`, `primary` or `borderless` variant and `action.event.name` from the allowlist. Optional `action.event.context` maps parameter names to input bindings. |

Each input needs a distinct path. Labels, placeholders and button text are limited to 512 bytes. No literal event parameters, hidden data bindings, callback expressions or custom submission targets are allowed.

**Before changing application state**, map the event to an explicit handler. Reauthorize the operation, validate expected context keys and types against a domain DTO, and obtain resource IDs from trusted state. The model controls wording and context mapping. For consequential operations, show a separate confirmation screen with server-authored labels and values. Apply idempotency and expire the stored revision after use. CSRF protection alone does not prevent duplicate submissions. No handler or follow-up AI request runs automatically.

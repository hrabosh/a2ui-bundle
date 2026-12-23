# Using A2UI Bundle

## Installation

The development package is available from the GitHub repository. Until a release is tagged and published, use a Composer VCS repository. Point Composer at the branch containing the code.

```sh
composer config repositories.hrabosh-a2ui vcs https://github.com/hrabosh/a2ui-bundle
composer require 'hrabosh/a2ui-bundle:dev-feat/catalog-ai-interactive-forms' symfony/twig-bundle
```

Once these features land on `main`, use `dev-main`. Commit the application's lock file. **Upgrading from the first renderer?** Require `symfony/twig-bundle` explicitly in the application for HTML rendering. It is now optional so a server can expose the catalog without installing TwigBundle. Check `config/bundles.php` for both bundles and add any missing entries.

```php
return [
    // Other application bundles
    Symfony\Bundle\TwigBundle\TwigBundle::class => ['all' => true],
    Hrabosh\A2uiBundle\HraboshA2uiBundle::class => ['all' => true],
];
```

The renderer works without custom configuration. [Configure Symfony AI or interactive forms](interactive.md) separately. To add the optional layout styles, run `php bin/console assets:install public` and load `/bundles/hrabosha2ui/a2ui.css` from the host layout. Adjust that URL for applications served from a subdirectory. Override the bundle templates under `templates/bundles/HraboshA2uiBundle/` if needed.

## Rendering

In a Twig HTML body use `{{ a2ui_surface(surfaceJson) }}`. In PHP, inject the renderer and handle invalid input before passing HTML to the response.

```php
use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Hrabosh\A2uiBundle\SurfaceRendererInterface;
use Symfony\Component\HttpFoundation\Response;

final readonly class DashboardResponse
{
    public function __construct(private SurfaceRendererInterface $renderer)
    {
    }

    public function fromJson(string $json): Response
    {
        try {
            return new Response($this->renderer->render($json));
        } catch (InvalidSurface) {
            return new Response('This view is unavailable.', 422);
        }
    }
}
```

Use a generic fallback. A Twig call may wrap exceptions in a Twig runtime error. Do not send exception details or unescaped model output to the browser. The Twig function returns HTML intended for an element body. Avoid script, attribute, URL and CSS contexts.

## Application components

Suppose an agent may request a count of the current user's tasks for 7 or 30 days. Expose that choice as a scalar parameter. Load the count from the application on each render. The following example assumes the host provides a `TaskCounter` with a permission-scoped query.

```php
<?php

declare(strict_types=1);

namespace App\Dashboard;

use App\Tasks\TaskCounter;
use Hrabosh\A2uiBundle\Attribute\AsA2uiComponent;
use Hrabosh\A2uiBundle\Component\ComponentInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

#[AsA2uiComponent(
    catalogId: 'example.org:desk',
    name: 'OpenTasks',
    template: 'dashboard/open_tasks.html.twig',
    description: 'Shows the number of open tasks for the signed-in user.',
)]
final readonly class OpenTasks implements ComponentInterface
{
    public function __construct(private TaskCounter $tasks)
    {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('days');
        $resolver->setAllowedTypes('days', 'int');
        $resolver->setAllowedValues('days', [7, 30]);
        $resolver->setInfo('days', 'Number of days to include from today.');
    }

    public function getContext(array $options): array
    {
        return [
            'days' => $options['days'],
            'count' => $this->tasks->countForCurrentUser($options['days']),
        ];
    }
}
```

Register the service with Symfony autoconfiguration enabled. Without autoconfiguration, tag the service manually with `hrabosh_a2ui.component` and set `catalog`, `name` and `template`. Duplicate catalog/name pairs fail container compilation. The Basic catalog is reserved.

In `templates/dashboard/open_tasks.html.twig`, use normal Twig HTML escaping.

```twig
<p>{{ count }} open tasks in the next {{ days }} days</p>
```

The agent sends an explicit catalog override for the leaf.

```json
{
  "version": "1.0",
  "createSurface": {
    "surfaceId": "work",
    "catalogId": "https://a2ui.org/specification/v1_0/catalogs/basic/catalog.json",
    "components": [
      {"id": "root", "component": "Card", "child": "tasks"},
      {"id": "tasks", "component": "OpenTasks", "@catalogId": "example.org:desk", "days": 7}
    ]
  }
}
```

A catalog ID is a local lookup key. The bundle never downloads a catalog or accepts a Twig template name from the payload. Component services are loaded lazily. Constructors, option definitions and normalizers must be side-effect free. The renderer validates the entire final tree before calling `getContext()`. Keep queries read-only and bounded. For large dashboards, batch or cache related lookups within the request.

**Authorization stays in your application.** Every registered leaf can be requested by name. Check access on each render using the actual user, tenant and object. Keep credentials, permissions and sensitive data out of model prompts. Treat supplied text as untrusted display content. Use a server-backed component for authoritative values. A saved view must be revalidated and reauthorized when opened.

## Supported profile

The renderer accepts one JSON object or a JSON array containing up to 64 messages for **one** surface. The array is a convenience for callers. Each entry is an A2UI message with `"version": "1.0"`. An HTTP stream must be framed and buffered by the host. This renderer has no session state between calls.

| Operation | Supported behavior |
| --- | --- |
| `createSurface` | First message. Nonempty surfaceId up to 128 bytes and the explicit [Basic catalog ID](https://a2ui.org/specification/v1_0/catalogs/basic/catalog.json). Optional inline components and object dataModel. |
| `updateComponents` | Add or replace full definitions by ID. Forward references may resolve later in the batch. Duplicate IDs within a single message fail. |
| `updateDataModel` | Replace the object root with an omitted path or `/`. Write nested object keys using absolute JSON Pointers. Null removes an object key. Replace arrays as a whole. |

The final graph must be a single tree rooted at `root`. Each component ID matches `[A-Za-z_][A-Za-z0-9_]{0,127}`. Cycles, missing IDs, shared children and orphans fail. If a changed layout removes components, send a fresh snapshot. Only the final definitions render. Keep JSON object member names unique because PHP's JSON decoder keeps the last value for repeated keys.

| Component | Accepted properties beyond id and component |
| --- | --- |
| `Text` | Literal string or `{"@path": "/inbox/summary"}` in `text`. Optional `variant` of `body` or `caption`. Plain text, up to 8192 bytes after resolution. |
| `Row`, `Column` | Fixed array of IDs in `children`. Optional Basic `align` and `justify` values. |
| `List` | Fixed `children` array, optional `align` and `direction`. |
| `Card` | One ID in `child`. |
| `Divider` | Optional `axis` of `horizontal` or `vertical`. |
| Registered leaves | `@catalogId` and named finite scalar options checked through Symfony OptionsResolver. |

Bindings support object keys, zero-based list indices and the `~0` and `~1` escapes. Pointers are limited to 1024 bytes and 32 segments. Text bindings must resolve to strings. Missing values fail instead of silently appearing as zero or blank.

`SurfaceRendererInterface` and `a2ui_surface()` are read-only. For `TextField`, `CheckBox` and `Button`, use [interactive forms](interactive.md#handle-a-form). This profile excludes media, dynamic list templates, weights, functions, metadata, surface deletion and progressive rendering. Unknown fields in rendered components and unsupported operations raise `InvalidSurface`. The renderer does not call an AI provider, generate prompts, persist layouts or execute model-generated code.

### Optional limits

```yaml
# config/packages/hrabosh_a2ui.yaml
hrabosh_a2ui:
    max_bytes: 131072
    max_components: 128
    max_depth: 24
```

These settings limit the input size, component count and final tree depth respectively. The root counts as depth one. The maximum configurable values are 1 MiB, 512 components and 48 levels. The JSON decoder has a separate depth limit of 64. Apply your own request limits and data-access budgets.

## Development

Use PHP 8.5 with Composer 2. Run `composer install` in a checkout, then `composer check`. The checks cover Composer metadata, PHPUnit, PHPStan at its highest level and PHP CS Fixer with PSR-12. The CI matrix pairs Symfony 7.4 with Symfony AI Platform 0.15 and Symfony 8.x with 1.0.0-BETA1. The tests use scripted responses and require no model credentials. They exercise generated JSON Schema with Opis and submit a native form using the CSRF token from rendered HTML.

`php examples/render.php` writes an HTML fragment to stdout. The standalone example wires internal services for convenience. Applications should depend on `SurfaceRendererInterface`, `InvalidSurface`, `AsA2uiComponent`, `ComponentInterface` and the documented Twig function. See the [integration guide](interactive.md) for the public catalog, generator and form interfaces. Classes marked `@internal` may change.

Protocol references include the [A2UI 1.0 specification](https://a2ui.org/specification/v1.0-a2ui/), [message schemas](https://a2ui.org/specification/v1.0/schemas/) and [Basic catalog guide](https://a2ui.org/specification/v1.0-basic-catalog-implementation-guide/).

# A2UI Bundle for Symfony

Render an AI-proposed interface with Twig. You define the catalog, allowed fields and actions in PHP. Symfony checks each proposal before rendering it. Add the companion UX package for interactive dashboards.

[**Try the playground**](https://hrabosh.github.io/a2ui-website/#playground) · [Component catalog](https://hrabosh.github.io/a2ui-website/components.html) · [Quickstart](https://hrabosh.github.io/a2ui-website/quickstart.html) · [Documentation](https://hrabosh.github.io/a2ui-website/core.html) · [Watch the demo](https://hrabosh.github.io/a2ui-website/#video) · [UX package](https://github.com/hrabosh/a2ui-ux)

[![CI](https://github.com/hrabosh/a2ui-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/hrabosh/a2ui-bundle/actions/workflows/ci.yml) [![Packagist](https://img.shields.io/packagist/v/hrabosh/a2ui-bundle)](https://packagist.org/packages/hrabosh/a2ui-bundle)

[![Inspection dashboard rendered with the UX extension and synthetic data](docs/media/assets.png)](https://hrabosh.github.io/a2ui-website/#video)

*The walkthrough shows a live generation with fictional inspection data. The PHP example runs separately in Symfony.*

**Experimental · PHP 8.5+ · Symfony 7.4 or 8.x · Twig 3 · MIT**

## Choose an integration

| Goal | Start here |
| --- | --- |
| Render the supported [A2UI 1.0 subset](docs/index.md#supported-profile) | [Core installation and renderer](docs/index.md) |
| Build a dashboard from your entity | [Doctrine fields and Maker commands](docs/doctrine.md#schema-driven-dashboards) |
| Handle an interactive form | [Symfony Forms and AI](docs/interactive.md) |
| Share saved views | [Flex, workspaces and profiler](docs/workspaces.md) |
| Limit model usage and data access | [Permissions and budgets](docs/private-views.md) |

```sh
composer require hrabosh/a2ui-bundle:^0.1 symfony/twig-bundle
```

Add [hrabosh/a2ui-ux](https://github.com/hrabosh/a2ui-ux) for the dashboard shown above. The core renderer works without a model or client-side JavaScript.

## New in 0.1.0

[Generate a scoped source or component](docs/doctrine.md#schema-driven-dashboards) and use field metadata to build a dashboard. CI checks the example message envelopes against pinned upstream JSON schemas. This is a profile check, not full protocol certification.

## Try it locally

From the project root, choose either Docker Compose or a local PHP installation.

### Docker Compose

Use this option if the default PHP on your machine is older than 8.5.

```sh
docker compose up --build
```

The container installs its own dependencies with PHP 8.5 and binds to localhost. The first build needs internet access. No host PHP, Composer or shared `vendor/` directory is required. Rebuild after changing source files. Press Ctrl+C to stop the demo.

### Local PHP 8.5+

Use the same PHP binary for Composer and the server. The demo needs development dependencies. With PHP 8.5 as the default CLI, run

```sh
php -v
composer install && php -S 127.0.0.1:8080 -t public examples/feedback.php
```

If PHP 8.5 is installed alongside another default PHP version and Composer is a PHP executable or PHAR, use

```sh
php8.5 "$(command -v composer)" install && \
    php8.5 -S 127.0.0.1:8080 -t public examples/feedback.php
```

If installation fails, resolve the first Composer error before starting the server. A missing `vendor/autoload.php` usually means installation did not complete.

### Try the form

Open [the local demo](http://127.0.0.1:8080/) and try **Preview** or **Cancel**. The [example form](examples/feedback.json) comes from an offline Symfony AI test platform. Symfony validates the POST and returns the selected event as JSON. No data goes to a provider. Run this demo on loopback only.

For a local PHP checkout, run `php examples/render.php` to try the [CLI example](examples/dashboard.json) and `composer check` to run the [quality checks](docs/index.md#development).

## Use it in an application

Follow the [installation instructions](docs/index.md#installation) to register the bundle. Pass a JSON string to the Twig function in an HTML body.

```twig
{{ a2ui_surface(surfaceJson) }}
```

Here is a complete input for that function.

```json
{
  "version": "1.0",
  "createSurface": {
    "surfaceId": "inbox",
    "catalogId": "https://a2ui.org/specification/v1_0/catalogs/basic/catalog.json",
    "components": [
      {"id": "root", "component": "Card", "child": "summary"},
      {"id": "summary", "component": "Text", "text": {"@path": "/status"}}
    ],
    "dataModel": {"status": "2 open tasks"}
  }
}
```

For PHP consumers, inject `Hrabosh\A2uiBundle\SurfaceRendererInterface` and call `$renderer->render($json)`. For business data, register an application service using `#[AsA2uiComponent]`. It can load current values with the signed-in user's permissions.

## Generate a view

After [configuring Symfony AI](docs/interactive.md#configure-generation), inject `SurfaceGeneratorInterface` and `SurfaceRendererInterface`. For example, with the [OpenTasks component](docs/index.md#application-components) registered, use

```php
$json = $generator->generate('Show my open tasks for the next seven days in a card using OpenTasks.');
$html = $renderer->render($json);
```

An explicit list of allowed events switches generation to interactive mode. [The integration guide](docs/interactive.md) covers the schema, form lifecycle and handling the selected event.

## Documentation

- [Install, configure and register a custom component](docs/index.md)
- [Protocol coverage and limits](docs/index.md#supported-profile)
- [Development and verification](docs/index.md#development)
- [MIT license](LICENSE)

This independent community project consumes the [A2UI specification](https://a2ui.org/specification/v1.0/schemas/). It has no affiliation with the A2UI or Symfony teams.

## Optional dashboards

[hrabosh/a2ui-ux](https://github.com/hrabosh/a2ui-ux) provides an optional catalog of dashboard widgets, a Symfony UX Twig Component and a Stimulus controller. The core renderer works independently of these packages.

Register a read-only data provider on an autoconfigured service or tag a service with `hrabosh_a2ui.data_source` and a unique `name`. Source names match `[a-z][a-z0-9_-]{0,63}`.

```php
use Hrabosh\A2uiBundle\Attribute\AsA2uiDataSource;
use Hrabosh\A2uiBundle\Data\DataSourceInterface;

#[AsA2uiDataSource('orders')]
final readonly class Orders implements DataSourceInterface
{
    public function read(): array
    {
        return ['rows' => []];
    }
}
```

Inject `Hrabosh\A2uiBundle\Data\DataSourceRegistry` to discover registered names with `names()` or resolve a single provider with `get('orders')`. Unknown names return null. Duplicate or malformed names fail at container compilation. Discovery does not instantiate providers or fetch rows.

The application owns the HTTP endpoint, authorization, tenant scope, row limits and JSON shape. Check access on every read before querying data and expose only fields that the client may see. The registry does not register routes or cache user data. See the UX package for its specific snapshot format.

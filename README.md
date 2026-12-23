# A2UI Bundle for Symfony

Build [A2UI 1.0](https://a2ui.org/specification/v1.0-a2ui/) views from Symfony components. Expose a catalog to a model, validate its proposed layout and render it through Twig. For interactive views, native Symfony Forms turn a user's submission into an A2UI event. Your application decides how to handle it.

**Experimental.** PHP 8.5+, Symfony 7.4 or 8.x, Twig 3. Implements a [subset of A2UI](docs/index.md#supported-profile). Symfony AI and Forms are independent opt-ins. Rendering a saved view needs no model credentials or JavaScript.

## Try it locally

In a checkout with development dependencies, run

```sh
composer install
php examples/render.php
composer check
php -S 127.0.0.1:8080 -t public examples/feedback.php
```

Open [the local demo](http://127.0.0.1:8080/) and try **Preview** or **Cancel**. The [example form](examples/feedback.json) comes from an offline Symfony AI test platform. Symfony validates the POST and returns the selected event as JSON. No data goes to a provider. Run this demo on loopback only.

The [CLI example](examples/dashboard.json) creates a card, attaches a list and changes the counter to “2 open tasks” using a data update. The tests also boot a real Symfony kernel and exercise a [custom component](tests/Integration/Badge.php).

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

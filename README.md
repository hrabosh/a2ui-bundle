# A2UI Bundle for Symfony

Turn an [A2UI 1.0](https://a2ui.org/specification/v1.0-a2ui/) message into an HTML fragment with Twig. The application owns the templates, permissions and queries. An agent can choose components, arrange them and supply validated options. No model credentials or JavaScript runtime are needed for rendering.

**Experimental.** Requires PHP 8.5+, Symfony 7.4 or 8.x and Twig 3. The bundle implements a [read-only subset](docs/index.md#supported-profile) of the Basic catalog and application-defined leaf components. The caller supplies a complete snapshot or a finite batch for one surface.

## Try it locally

From a checkout of this branch, run

```sh
composer install
php examples/render.php
composer check
```

The [example](examples/dashboard.json) creates a card, attaches a list and changes the counter to “2 open tasks” using a data update. The tests also boot a real Symfony kernel and exercise a [custom component](tests/Integration/Badge.php).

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

- [Install, configure and register a custom component](docs/index.md)
- [Protocol coverage and limits](docs/index.md#supported-profile)
- [Development and verification](docs/index.md#development)
- [MIT license](LICENSE)

This independent community project consumes the [A2UI specification](https://a2ui.org/specification/v1.0/schemas/). It has no affiliation with the A2UI or Symfony teams.

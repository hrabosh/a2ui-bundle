# Query Doctrine entities

Install `doctrine/orm:^3.8` in the application and use its configured entity manager. The bridge is optional. The core bundle does not register controllers, discover entities globally or require a database.

```php
use Doctrine\ORM\Mapping as ORM;
use Hrabosh\A2uiBundle\Doctrine\Field;

#[ORM\Entity]
class Purchase
{
    #[ORM\Id, ORM\Column, Field(sortable: true)]
    private int $id;

    #[ORM\Column]
    private int $tenant;

    #[ORM\Column, Field(searchable: true, filterable: true, groupable: true)]
    private string $city;

    #[ORM\Column, Field(sortable: true, aggregates: ['sum', 'avg', 'min', 'max'])]
    private int $amount;
}
```

Create the source **after authorization** in a request-scoped factory or from a tagged provider implementing `QueryableSourceInterface`. For example, inside a provider method with the current tenant and injected entity manager available, use

```php
$scope = $manager->createQueryBuilder()
    ->select('p')->from(Purchase::class, 'p')
    ->where('p.tenant = :tenant')->setParameter('tenant', $tenantId);

$source = new \Hrabosh\A2uiBundle\Doctrine\DoctrineSource($scope);
$capabilities = $source->schema();
$page = $source->query([
    'filters' => ['city' => 'Brno'],
    'groups' => ['city'],
    'sort' => 'amount', 'direction' => 'desc', 'size' => 25, 'page' => 1,
]);
```

Expose only `schema()` to the model. Bind its proposed view to known sources. Never accept DQL, expressions, class names or tenant IDs from the client. A field without `#[Field]` is private. All exposed fields are returned in rows. Use a single root with a single exposed scalar identifier and WHERE constraints. Joins, grouping and pagination in the scope are rejected. The adapter replaces projections and ordering. Reserve the `a2ui_` parameter prefix.

Supported column types are string, ascii_string, text, boolean, integer, smallint, bigint, float and decimal. Use a projection for derived fields like calendar month. Search uses literal substring matching with database LOWER semantics, AND across up to 12 words and OR across searchable fields. Filters use equality. Sort ties resolve by identifier. Grouping and numeric aggregates are opt-in. Up to five dimensions, 100 buckets each, and 1–100 rows per page are supported. `read()` returns the first ten rows with totals. `query()` returns `rows`, `page`, `size`, `total`, `totals` and `groups`. Each aggregate name combines operation and field, e.g. `sum_amount`. Groups add `key`. Empty selections have zero count and may have null aggregates. Keep database numeric precision in mind.

Map invalid options and bucket overflow to a validation response. Set application-specific rate limits and authorization on metadata and query endpoints. Aggregates and page use separate queries. Use a database transaction with appropriate isolation if a consistent point-in-time read is required.

## Schema-driven dashboards

In a Symfony app with MakerBundle enabled in dev, Doctrine ORM, Security and Twig, run

```sh
composer require --dev symfony/maker-bundle
php bin/console make:a2ui:source Inspection
php bin/console make:a2ui:component Meter
```

The first command targets the existing `Entity\Inspection` in your configured root namespace. It registers the source as `inspection`. Implement the `A2UI_READ` voter, replace the empty query with the authenticated tenant scope and add `#[Field]` to the identifier and allowed scalars. The second command generates a component and Twig template in your configured paths. Adapt the sample catalog ID.

```php
#[ORM\Column, Field(sortable: true, filterable: true, aggregates: ['avg'], unit: 'kW', precision: 1)]
private float $ratedPower;

#[ORM\Column, Field(aggregates: ['sum'], permission: 'VIEW_COST', currency: 'EUR', label: 'Annual cost')]
private int $annualCost;
```

Amounts are in major units. Supply an uppercase three-letter currency code or a unit suffix. Precision controls display (0–8 decimal places). All three settings require numeric fields. Date and datetime types support mutable and immutable mappings. Use a consistent application timezone. Range bounds are inclusive database-formatted strings.

Extend `DoctrineResource` for fresh authorization per operation or implement `SchemaSourceInterface` for other backends. GET via `DataSourceRegistry::execute($name)` returns only the authorized schema. POST via `execute($name, $input)` returns paged rows and aggregates. Enforce access on both routes, restrict queries and send private, no-store responses. A field with `exposeToAi: false` stays available to an authorized human. Build model input only from `aiSchema()`. Never send database rows or the full human-facing schema to the model.

CI validates the example message envelopes with Opis against [upstream A2UI 1.0](https://github.com/a2ui-project/a2ui/tree/dcc9f1820f6daacb2b8cd78ef2aa630c7f517651/specification/v1_0/json). Reproduce with `php tests/protocol.php /path/to/a2ui/specification/v1_0/json`. Catalog-specific semantics are covered separately by the supported subset tests.

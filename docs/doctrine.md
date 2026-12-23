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

# Private views and generation limits

All integrations are opt-in. The bundle exposes no routes or anonymous accounts. The host authenticates the user, verifies organization membership and implements `View\ViewContextProviderInterface`. Construct a fresh `ViewContext(tenant, user, branch)` from that trusted context for every operation. Do not accept owner or tenant in a request body.

## Persistence

```yaml
hrabosh_a2ui:
    storage:
        adapter: doctrine
        manager: doctrine.orm.entity_manager
        max_versions: 20
        max_views: 100
        max_bytes: 65536
```

- `memory` is process-local and intended for tests.
- `filesystem` writes private files using flock and atomic rename. The default directory is `%kernel.project_dir%/var/a2ui/views`. Configure `directory` on persistent local storage outside the web root.
- `doctrine` needs Doctrine ORM ^3.8. Map the attribute entity `Hrabosh\A2uiBundle\Doctrine\ViewLibrary` and create a migration before use. Example for an app installed by Composer

```yaml
doctrine:
    orm:
        mappings:
            A2uiViews:
                type: attribute
                is_bundle: false
                dir: '%kernel.project_dir%/vendor/hrabosh/a2ui-bundle/src/Doctrine'
                prefix: Hrabosh\A2uiBundle\Doctrine
```

A custom adapter is a service ID implementing `Hrabosh\A2uiBundle\View\ViewStorageInterface`. Custom services supply their own limits. Built-in stores persist one bounded JSON collection per tenant/user, including history, and rewrite that collection on changes. Use a normalized custom store for large libraries. Doctrine uses a versioned row and an isolated unit of work on the same connection. Files require a reliable local filesystem. Encrypt and back up the storage as appropriate. Deletion removes the entire private history.

```php
$scope = $contexts->current();
$first = $storage->save($scope, 'My orders', $validatedJson);
$latest = $storage->save($scope, $first->name, $editedJson, $first->id, $first->revision);
$versions = $storage->history($scope, $first->id);
$storage->delete($scope, $latest->id, $latest->revision);
```

Use `list` and `find` only after authorizing the action. Return metadata to the list UI. Present `RevisionConflict` as HTTP 409 and let the user reload. Recovery saves a selected history entry against the current revision, producing a new revision. Store definitions and filter preferences only. Revalidate untrusted JSON against the current component catalog on write and read, then query fresh data. Never replay stored HTML.

## Scoped queries

Install `symfony/security-core` and pass Symfony's authorization checker to `DoctrineSource`. Mark the entity with `#[Resource(permission: 'REPORT_READ')]` and properties with e.g. `#[Field(sortable: true, permission: 'VIEW_PRICE')]`. The subject passed to voters is the entity class name. Protected resources require a grant, protected fields are omitted unless granted, and the identifier must remain available. Excluded fields cannot participate in filtering, ordering, grouping, aggregate or search. Set `exposeToAi: false` to further reduce `aiSchema()`. This does not redact arbitrary text in a prompt. Recreate the provider per request, including for metadata and exports. Restrict its QueryBuilder to the authorized tenant and rows before passing it in.

```php
$params = new ViewParameters($contexts->current(), $clock->now());
$source = new DoctrineSource($scopedQuery, $authorization, $params);
$result = $source->query([
    'filters' => ['location' => '@currentBranch', 'assigned' => '@currentUser'],
    'ranges' => ['date' => ['from' => '@today-30d', 'to' => '@today']],
]);
```

Both bounds are inclusive. Use ISO dates on a filterable string projection. Only `@today`, +/- up to 999 days, `@currentUser` and `@currentBranch` resolve. Missing context or unknown aliases fail closed. Store the unresolved values. These filters never replace authorization.

## Generation limits

`AI\GenerationBudget` requires `symfony/rate-limiter` and a context provider. Inject two Symfony limiter factories (per-user minute and day windows), a private persistent directory and positive limits. Use shared, locked limiter state between workers. A local file ledger serializes monthly reservations across workers on one host. Use a shared transactional quota service for multi-host deployments. Configure a provider spending cap separately.

Call `$settle = $budget->reserve($estimatedInputTokens)` before contacting the provider. Enforce `$budget->maxOutput` on its API. In a finally block call `$settle($usage['input_tokens'] ?? null, $usage['output_tokens'] ?? null)`. A missing usage report keeps the full reservation. Concurrency slots expire after five minutes, so configure shorter request deadlines. BudgetExceeded indicates a denied request. Each reservation holds the configured input plus output maxima, weighted by integer `inputCost` and `outputCost`. Defaults count tokens. To use monetary estimates, set per-token costs and monthly caps in the same integer subunit for the chosen model. Use a conservative estimator and monitor actual usage.

For the optional Symfony AI adapter, set `hrabosh_a2ui.ai.budget` to your GenerationBudget service ID. The adapter sends `max_tokens` and settles reported prompt and completion tokens when the platform supplies token usage metadata. Check provider support for this option. Hosts using a different model client must call the budget explicitly. No limits are active unless configured.

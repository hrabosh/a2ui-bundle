# Symfony Flex, shared views and profiling

## Install with Symfony Flex

For a Symfony application with Flex 2.12 or later, add our recipe endpoint before the standard defaults. Merge it with any endpoints already in use.

```json
{
    "extra": {
        "symfony": {
            "endpoint": [
                "https://raw.githubusercontent.com/hrabosh/a2ui-bundle/main/recipes/index.json",
                "flex://defaults"
            ]
        }
    }
}
```

```sh
composer require hrabosh/a2ui-bundle:dev-main hrabosh/a2ui-ux:dev-main
```

Omit the second package for core only. The 0.1 recipes use the dev-main aliases. They register both bundles and create `config/packages/hrabosh_a2ui.yaml` and `config/packages/hrabosh_a2ui_ux.yaml`. Review the generated changes and commit the lock files. Existing projects can merge the files manually. For reproducible deployments pin the index URL to a reviewed commit instead of main. This is a project-maintained endpoint outside the central Symfony catalog. Test the manifests with `sh tests/flex.sh`.

Use the [UX installation instructions](https://github.com/hrabosh/a2ui-ux#install) for Stimulus registration and styles. Register your own authenticated data endpoint. Credentials, database access and routes remain opt-in.

## Share a definition

Configure [view storage](private-views.md), then inject `Hrabosh\A2uiBundle\View\ViewWorkspace`. Supply a new `ViewContext` from verified membership for each operation. Private keys are unchanged. Built-in stores use independent collections for each user, team and organization. Custom adapters **must** key collections by `$context->key()` to support sharing.

```php
use Hrabosh\A2uiBundle\View\Audience;
use Hrabosh\A2uiBundle\View\ViewContext;

$member = new ViewContext($organizationId, $userId, $branchId, $verifiedTeamId);
$shared = $workspace->save($member, Audience::Team, 'My inspections', $validatedJson, membersCanEdit: false);
$visible = $workspace->list($member);
$revisions = $workspace->history($member, Audience::Team, $shared->view->id);
```

- A publication is a new copy. Keep the original private. Use `Audience::Organization` to publish to the entire organization. A team requires an active team ID.
- The owner can change `membersCanEdit` on save or delete the shared copy. Editors can update content and read history. Readers receive the current revision. Write and delete require the current `expectedRevision`. ACL changes create revisions too. Restoring content cannot restore earlier permissions.
- Enforce publication privileges in the host, e.g. a Symfony voter. Keep raw storage internal. The client may select an audience, never the trusted team or tenant. The owner is derived from the user and tenant. A member who leaves loses access, including ownership controls. Plan for ownership handover before removing members.
- Validate definitions on save and read. Requery data under the reader's permissions. Labels, free text and filters may themselves contain private data. Review these before sharing. Deleting a publication cannot erase copies already made by readers.
- The storage limits apply per collection, including the serialized ACL envelope. Use custom normalized storage for large teams.

## Symfony Profiler

The bundle adds an **A2UI** panel when Symfony's profiler service exists. Install `symfony/web-profiler-bundle` in development only. No instrumentation service is registered without the profiler. Use the profiler link on the actual HTTP request, including the AJAX or streamed response.

- Twig rendering records validated component types, counts and elapsed time.
- `DataSourceRegistry::execute('orders')` profiles a read. Pass a second argument containing the query array to profile a query and the number of returned rows. Direct calls through `get()` remain uninstrumented.
- The Symfony AI adapter records model, time, outcome and prompt/completion usage when available. Custom clients may inject `?Activity $activity = null` from `Hrabosh\A2uiBundle\Profiler` and call `generation($model, $startedAt, $success, $inputTokens, $outputTokens)` in a finally block. Use `hrtime(true)` for the start time.
- The collector takes its final snapshot after response streaming. It retains up to 200 events and excludes prompts, record values, filters, exception text and credentials. Other Symfony collectors can capture sensitive data. Keep the entire profiler private.

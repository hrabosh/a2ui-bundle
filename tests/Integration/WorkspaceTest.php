<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\View\Audience;
use Hrabosh\A2uiBundle\View\InMemoryViewStorage;
use Hrabosh\A2uiBundle\View\RevisionConflict;
use Hrabosh\A2uiBundle\View\ViewAccessDenied;
use Hrabosh\A2uiBundle\View\ViewContext;
use Hrabosh\A2uiBundle\View\ViewWorkspace;
use PHPUnit\Framework\TestCase;

final class WorkspaceTest extends TestCase
{
    public function testMembershipAndScopeIsolation(): void
    {
        $service = new ViewWorkspace(new InMemoryViewStorage());
        $alex = new ViewContext('north', 'alex', team: 'ops');
        $sam = new ViewContext('north', 'sam', team: 'ops');
        $lee = new ViewContext('north', 'lee', team: 'sales');
        $jules = new ViewContext('south', 'alex', team: 'ops');
        foreach (Audience::cases() as $audience) {
            $created = $service->save($alex, $audience, 'Example', '{"empty":{}}');
            self::assertTrue($created->owner);
            self::assertSame('{"empty":{}}', $created->view->definition);
            self::assertSame([], $service->history($jules, $audience, $created->view->id));
        }
        self::assertCount(3, $service->list($alex));
        self::assertCount(2, $service->list($sam));
        self::assertCount(1, $service->list($lee));
        self::assertCount(0, $service->list($jules));
        $this->expectException(ViewAccessDenied::class);
        $service->save(new ViewContext('north', 'guest'), Audience::Team, 'No team', '{}');
    }

    public function testOwnershipSurvivesEditsAndRevocation(): void
    {
        $service = new ViewWorkspace(new InMemoryViewStorage());
        $alex = new ViewContext('north', 'alex');
        $sam = new ViewContext('north', 'sam');
        $org = Audience::Organization;
        $id = $service->save($alex, $org, 'Example', '{}', membersCanEdit: true)->view->id;
        $edit = $service->save($sam, $org, 'Updated', '{}', $id, 1);
        self::assertFalse($edit->owner);
        self::assertTrue($edit->canEdit());
        foreach ([
            static fn () => $service->delete($sam, $org, $id, 2),
            static fn () => $service->save($sam, $org, 'ACL', '{}', $id, 2, false),
        ] as $forbidden) {
            try {
                $forbidden();
                self::fail('Owner only');
            } catch (ViewAccessDenied) {
            }
        }
        try {
            $service->save($alex, $org, 'Old', '{}', $id, 1);
            self::fail('Expected stale revision');
        } catch (RevisionConflict) {
        }
        $service->save($alex, $org, 'Updated', '{}', $id, 2, false);
        self::assertCount(3, $service->history($alex, $org, $id));
        self::assertCount(1, $service->history($sam, $org, $id));
        self::assertFalse($service->history($sam, $org, $id)[0]->canEdit());
        try {
            $service->save($sam, $org, 'Invalid', '{}', $id, 3);
            self::fail('View only');
        } catch (ViewAccessDenied) {
        }
        $service->delete($alex, $org, $id, 3);
        self::assertSame([], $service->list($sam));
    }
}

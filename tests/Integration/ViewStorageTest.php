<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Hrabosh\A2uiBundle\Doctrine\DoctrineViewStorage;
use Hrabosh\A2uiBundle\Doctrine\ViewLibrary;
use Hrabosh\A2uiBundle\View\FilesystemViewStorage;
use Hrabosh\A2uiBundle\View\InMemoryViewStorage;
use Hrabosh\A2uiBundle\View\RevisionConflict;
use Hrabosh\A2uiBundle\View\ViewContext;
use Hrabosh\A2uiBundle\View\ViewParameters;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ViewStorageTest extends TestCase
{
    /** @return iterable<array{string}> */
    public static function adapters(): iterable
    {
        yield ['memory'];
        yield ['filesystem'];
        yield ['doctrine'];
    }

    #[DataProvider('adapters')]
    public function testOwnerIsolationHistoryAndStaleWriters(string $adapter): void
    {
        $path = sys_get_temp_dir() . '/views-' . bin2hex(random_bytes(6));
        $config = ORMSetup::createAttributeMetadataConfig([__DIR__], true);
        $config->enableNativeLazyObjects(true);
        $em = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $config);
        (new SchemaTool($em))->createSchema([$em->getClassMetadata(ViewLibrary::class)]);
        $store = match ($adapter) {
            'filesystem' => new FilesystemViewStorage($path, 1, 2),
            'doctrine' => new DoctrineViewStorage($em, 1, 2),
            default => new InMemoryViewStorage(1, 2),
        };
        $scope = new ViewContext('north', 'alex');
        $other = new ViewContext('south', 'alex');
        $view = $store->save($scope, 'Orders', '{"version":1}');
        self::assertSame(1, $view->revision);
        self::assertNull($store->find($other, $view->id));
        self::assertSame([], $store->list(new ViewContext('north', 'bob')));
        self::assertCount(1, $store->list($scope));
        try {
            $store->save($scope, 'Limit', '[]');
            self::fail('Quota not enforced');
        } catch (\OverflowException) {
        }
        foreach ([1, 2] as $revision) {
            $store->save($scope, 'Orders', '{"v":2}', $view->id, $revision);
        }
        self::assertSame([3, 2], array_column($store->history($scope, $view->id), 'revision'));
        foreach ([$scope, $other] as $context) {
            try {
                $store->save($context, 'Old', '{}', $view->id, 1);
                self::fail('Stale write');
            } catch (RevisionConflict) {
            }
            try {
                $store->delete($context, $view->id, 2);
                self::fail('Stale delete');
            } catch (RevisionConflict) {
            }
        }
        self::assertSame(3, $store->find($scope, $view->id)?->revision);
        $store->delete($scope, $view->id, 3);
        self::assertSame([], $store->list($scope));
        if (is_dir($path)) {
            foreach (glob($path . '/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($path);
        }
    }

    public function testRelativeDatesAndBoundContext(): void
    {
        $p = new ViewParameters(new ViewContext('north', 'alex', 'Brno'), new \DateTimeImmutable('2026-12-23'));
        self::assertSame('2027-01-22', $p->resolve('@today+30d'));
        self::assertSame('2026-12-22', $p->resolve('@today-1d'));
        self::assertSame('Brno', $p->resolve('@currentBranch'));
        self::assertSame('alex', $p->resolve('@currentUser'));
        $this->expectException(\InvalidArgumentException::class);
        $p->resolve('@other');
    }
}

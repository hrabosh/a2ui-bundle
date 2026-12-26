<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Hrabosh\A2uiBundle\Doctrine\DoctrineSource;
use Hrabosh\A2uiBundle\Doctrine\Field;
use Hrabosh\A2uiBundle\View\ViewContext;
use Hrabosh\A2uiBundle\View\ViewParameters;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

#[ORM\Entity]
final class Purchase
{
    public function __construct(
        #[ORM\Id, ORM\Column, Field]
        public int $id,
        #[ORM\Column, Field(permission: 'TENANT', exposeToAi: false)]
        public int $tenant,
        #[ORM\Column, Field(filterable: true, searchable: true, groupable: true)]
        public string $city,
        #[ORM\Column, Field(sortable: true, label: 'Order value', currency: 'CZK', precision: 2, aggregates: ['sum', 'avg', 'min', 'max'])]
        public int $amount,
    ) {
    }
}

final class DoctrineSourceTest extends TestCase
{
    private DoctrineSource $source;
    private \Doctrine\ORM\QueryBuilder $scope;

    protected function setUp(): void
    {
        $config = ORMSetup::createAttributeMetadataConfig([__DIR__], true);
        $config->enableNativeLazyObjects(true);
        $manager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $config);
        (new SchemaTool($manager))->createSchema([$manager->getClassMetadata(Purchase::class)]);
        foreach ([[1, 1, 'Brno', 30], [2, 1, 'Brno', 20], [3, 1, 'Praha', 20], [4, 2, 'Brno', 50]] as $row) {
            $manager->persist(new Purchase(...$row));
        }
        $manager->flush();
        $scope = $manager->createQueryBuilder()->select('p')->from(Purchase::class, 'p')->where('p.tenant = :tenant')->setParameter('tenant', 1);
        $this->scope = $scope;
        $this->source = new DoctrineSource($scope);
    }

    public function testSchemaOnlyDiscoveryAndFormatting(): void
    {
        $resource = new class ($this->scope) extends \Hrabosh\A2uiBundle\Doctrine\DoctrineResource {
            public function __construct(private \Doctrine\ORM\QueryBuilder $scope)
            {
            }

            protected function source(): DoctrineSource
            {
                return new DoctrineSource($this->scope);
            }
        };
        self::assertSame(['schema' => $resource->aiSchema()], $resource->read());
        $amount = $resource->schema()['amount'];
        self::assertIsArray($amount);
        self::assertSame('Order value', $amount['label']);
        self::assertSame('CZK', $amount['currency']);
        self::assertSame(2, $amount['precision']);
        self::assertSame(3, $resource->query([])['total']);
        $this->expectException(\InvalidArgumentException::class);
        new Field(currency: 'EUR', unit: 'kg');
    }

    public function testPrivateSchemaAndContextualFilters(): void
    {
        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturn(true);
        $parameters = new ViewParameters(new ViewContext('north', 'me', 'Brno'), new \DateTimeImmutable());
        $source = new DoctrineSource($this->scope, $checker, $parameters);
        self::assertArrayHasKey('tenant', $source->schema());
        self::assertArrayNotHasKey('tenant', $source->aiSchema());
        self::assertSame(2, $source->query(['filters' => ['city' => '@currentBranch']])['total']);
        self::assertSame(1, $source->query(['ranges' => ['city' => ['from' => 'P']]])['total']);
    }

    public function testScopeProjectionStablePagingAndFullSetAggregates(): void
    {
        self::assertSame(['id', 'city', 'amount'], array_keys($this->source->schema()));
        $result = $this->source->query(['sort' => 'amount', 'page' => 2, 'size' => 1, 'groups' => ['city']]);
        self::assertSame([['id' => 3, 'city' => 'Praha', 'amount' => 20]], $result['rows']);
        self::assertSame(3, $result['total']);
        self::assertIsArray($result['totals']);
        self::assertSame(70, $result['totals']['sum_amount']);
        self::assertIsArray($result['groups']);
        self::assertIsArray($result['groups']['city']);
        self::assertIsArray($result['groups']['city'][0]);
        self::assertEquals(25, $result['groups']['city'][0]['avg_amount']);
        self::assertSame(2, $this->source->query(['filters' => ['city' => 'Brno'], 'query' => 'BR'])['total']);
        self::assertSame(0, $this->source->query(['query' => '%'])['total']);
        self::assertSame(3, $this->source->read()['total']);
    }

    /** @return iterable<array{array<string, mixed>}> */
    public static function invalid(): iterable
    {
        foreach ([['size' => 101], ['sort' => 'city'], ['sort' => 'tenant'], ['direction' => 'sideways'], ['groups' => ['id']], ['filters' => ['tenant' => 2]], ['fields' => ['tenant']]] as $input) {
            yield [$input];
        }
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('invalid')]
    public function testRejectsUnsupportedOptions(array $input): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->source->query($input);
    }
}

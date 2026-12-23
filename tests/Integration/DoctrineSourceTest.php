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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[ORM\Entity]
final class Purchase
{
    public function __construct(
        #[ORM\Id, ORM\Column, Field]
        public int $id,
        #[ORM\Column]
        public int $tenant,
        #[ORM\Column, Field(filterable: true, searchable: true, groupable: true)]
        public string $city,
        #[ORM\Column, Field(sortable: true, aggregates: ['sum', 'avg', 'min', 'max'])]
        public int $amount,
    ) {
    }
}

final class DoctrineSourceTest extends TestCase
{
    private DoctrineSource $source;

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
        $this->source = new DoctrineSource($scope);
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

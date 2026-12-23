<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\Attribute\AsA2uiDataSource;
use Hrabosh\A2uiBundle\Data\DataSourceRegistry;
use Hrabosh\A2uiBundle\DependencyInjection\RegisterDataSourcesPass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

final class DataSourceTest extends TestCase
{
    public function testLazyAllowlistAndRequestScopedReads(): void
    {
        $kernel = new FixtureKernel('test', true);
        $kernel->boot();
        try {
            $registry = $kernel->getContainer()->get('fixture.sources');
            self::assertInstanceOf(DataSourceRegistry::class, $registry);
            self::assertSame(['orders'], $registry->names());
            self::assertNull($registry->get('other'));
            self::assertSame(0, Orders::$instances);
            $source = $registry->get('orders');
            self::assertInstanceOf(Orders::class, $source);
            self::assertSame(['reads' => 1], $source->read());
            self::assertSame(['reads' => 2], $source->read());
        } finally {
            $kernel->shutdown();
        }
    }

    /** @return iterable<array{string, class-string}> */
    public static function invalid(): iterable
    {
        yield ['orders', Orders::class];
        yield ['bad/name', Orders::class];
        yield ['other', \stdClass::class];
    }

    /** @param class-string $class */
    #[DataProvider('invalid')]
    public function testInvalidRegistrationFailsAtCompileTime(string $name, string $class): void
    {
        $container = new ContainerBuilder();
        $container->register(DataSourceRegistry::class);
        $container->register('base', Orders::class)->addTag(AsA2uiDataSource::TAG, ['name' => 'orders']);
        $container->register('invalid', $class)->addTag(AsA2uiDataSource::TAG, ['name' => $name]);
        $this->expectException(InvalidArgumentException::class);
        (new RegisterDataSourcesPass())->process($container);
    }
}

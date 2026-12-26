<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\AI\SurfaceGeneratorInterface;
use Hrabosh\A2uiBundle\Catalog\CatalogInterface;
use Hrabosh\A2uiBundle\Data\DataSourceRegistry;
use Hrabosh\A2uiBundle\Form\SurfaceFormFactoryInterface;
use Hrabosh\A2uiBundle\HraboshA2uiBundle;
use Hrabosh\A2uiBundle\SurfaceRendererInterface;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;
use Symfony\Component\HttpKernel\Kernel;

final class FixtureKernel extends Kernel
{
    /** @return iterable<BundleInterface> */
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new \Symfony\Bundle\MakerBundle\MakerBundle();
        yield new TwigBundle();
        yield new HraboshA2uiBundle();
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'test' => true,
                'profiler' => ['enabled' => true],
                'secret' => 'fixture-only',
                'form' => true,
                'csrf_protection' => true,
                'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            ]);
            $container->loadFromExtension('twig', [
                'strict_variables' => true,
                'default_path' => __DIR__ . '/templates',
            ]);
            $container->setAlias('fixture.activity', \Hrabosh\A2uiBundle\Profiler\Activity::class)->setPublic(true);
            $container->register('fixture.platform', PlatformInterface::class)->setSynthetic(true)->setPublic(true);
            $container->loadFromExtension('hrabosh_a2ui', [
                'max_depth' => 6,
                'forms' => true,
                'ai' => ['platform' => 'fixture.platform', 'model' => 'fixture-model'],
            ]);
            $container->setAlias('fixture.forms', SurfaceFormFactoryInterface::class)->setPublic(true);
            $container->setAlias('fixture.catalog', CatalogInterface::class)->setPublic(true);
            $container->setAlias('fixture.generator', SurfaceGeneratorInterface::class)->setPublic(true);
            $container->setAlias('fixture.stack', 'request_stack')->setPublic(true);
            $container->register(Orders::class, Orders::class)->setAutoconfigured(true);
            $container->setAlias('fixture.sources', DataSourceRegistry::class)->setPublic(true);
            $container->register(Badge::class, Badge::class)->setAutoconfigured(true)->setPublic(true);
            $container->setAlias('fixture.renderer', SurfaceRendererInterface::class)->setPublic(true);
            $container->setAlias('fixture.twig', 'twig')->setPublic(true);
        });
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__, 2) . '/var/fixture';
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/cache/' . PHP_VERSION_ID . '-' . self::VERSION_ID;
    }
}

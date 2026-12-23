<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\HraboshA2uiBundle;
use Hrabosh\A2uiBundle\SurfaceRendererInterface;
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
        yield new TwigBundle();
        yield new HraboshA2uiBundle();
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', ['test' => true, 'secret' => 'fixture-only']);
            $container->loadFromExtension('twig', [
                'strict_variables' => true,
                'default_path' => __DIR__ . '/templates',
            ]);
            $container->loadFromExtension('hrabosh_a2ui', ['max_depth' => 6]);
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

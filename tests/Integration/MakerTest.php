<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class MakerTest extends TestCase
{
    public function testGenerateBothScaffolds(): void
    {
        $kernel = new FixtureKernel('test', true);
        $root = $kernel->getProjectDir();
        $loader = new ClassLoader();
        $loader->addPsr4('App\\', $root . '/src');
        $loader->register(true);
        $fs = new Filesystem();
        try {
            $app = new Application($kernel);
            foreach (['source' => 'Inspection', 'component' => 'Meter'] as $command => $name) {
                $tester = new CommandTester($app->find('make:a2ui:' . $command));
                $tester->execute(['name' => $name], ['interactive' => false]);
                $tester->assertCommandIsSuccessful();
                $file = $root . '/src/A2ui/' . $name . ucfirst($command) . '.php';
                self::assertFileExists($file);
                $code = (string) file_get_contents($file);
                self::assertNotEmpty(token_get_all($code, TOKEN_PARSE));
                self::assertStringContainsString('source' === $command ? '1 = 0' : 'a2ui/meter.html.twig', $code);
            }
            self::assertFileExists(__DIR__ . '/templates/a2ui/meter.html.twig');
        } finally {
            $kernel->shutdown();
            $loader->unregister();
            $fs->remove([$root . '/src/A2ui', __DIR__ . '/templates/a2ui/meter.html.twig']);
        }
    }
}

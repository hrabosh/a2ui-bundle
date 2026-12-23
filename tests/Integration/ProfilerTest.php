<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\Data\DataSourceRegistry;
use Hrabosh\A2uiBundle\Profiler\A2uiCollector;
use Hrabosh\A2uiBundle\Profiler\Activity;
use Hrabosh\A2uiBundle\SurfaceRendererInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProfilerTest extends TestCase
{
    public function testWiringAndLateStreamCollection(): void
    {
        $kernel = new FixtureKernel('test', true);
        try {
            $kernel->boot();
            $services = $kernel->getContainer();
            $activity = $services->get('fixture.activity');
            $renderer = $services->get('fixture.renderer');
            $sources = $services->get('fixture.sources');
            self::assertInstanceOf(Activity::class, $activity);
            self::assertInstanceOf(SurfaceRendererInterface::class, $renderer);
            self::assertInstanceOf(DataSourceRegistry::class, $sources);
            $renderer->render((string) file_get_contents(dirname(__DIR__, 2) . '/examples/dashboard.json'));
            $sources->execute('orders');
            $collector = new A2uiCollector($activity);
            $collector->collect(Request::create('/?q=private'), new Response('private'));
            $profile = clone $collector;
            $activity->generation('example', hrtime(true), true, 250, 42);
            $profile->lateCollect();
            $activity->reset();
            self::assertSame([], $activity->events());
            self::assertSame(['Render', 'Read', 'Generation'], array_column($profile->getEvents(), 'type'));
            self::assertSame(42, $profile->getEvents()[2]['output']);
            self::assertStringNotContainsString('private', serialize($profile));
            self::assertStringNotContainsString('2 open tasks', serialize($profile));
        } finally {
            $kernel->shutdown();
        }
    }
}

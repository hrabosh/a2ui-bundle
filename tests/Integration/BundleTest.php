<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Hrabosh\A2uiBundle\SurfaceRendererInterface;
use PHPUnit\Framework\TestCase;
use Twig\Environment;

final class BundleTest extends TestCase
{
    private FixtureKernel $kernel;
    private SurfaceRendererInterface $renderer;

    protected function setUp(): void
    {
        $this->kernel = new FixtureKernel('test', true);
        $this->kernel->boot();
        $renderer = $this->kernel->getContainer()->get('fixture.renderer');
        self::assertInstanceOf(SurfaceRendererInterface::class, $renderer);
        $this->renderer = $renderer;
    }

    protected function tearDown(): void
    {
        $this->kernel->shutdown();
    }

    public function testRendersExampleAndAppliesUpdatesBeforeBinding(): void
    {
        $json = file_get_contents(dirname(__DIR__, 2) . '/examples/dashboard.json');
        self::assertIsString($json);
        $html = $this->renderer->render($json);
        self::assertStringContainsString('2 open tasks', $html);
        self::assertStringNotContainsString('Loading', $html);
        self::assertStringContainsString('class="a2ui-card"', $html);
        self::assertStringContainsString('data-justify="spaceBetween"', $html);
        self::assertSame(2, substr_count($html, '<li>'));
        self::assertSame($html, $this->renderer->render($json));
    }

    public function testTwigFunctionLoadsCustomServiceAndEscapesHtml(): void
    {
        $twig = $this->kernel->getContainer()->get('fixture.twig');
        self::assertInstanceOf(Environment::class, $twig);
        $template = $twig->createTemplate('{{ a2ui_surface(input) }}');
        $html = $template->render(['input' => $this->message([
            ['id' => 'root', 'component' => 'Badge', '@catalogId' => 'example.org:desk', 'period' => 7],
        ])]);
        self::assertStringContainsString('<strong>&lt;Week&gt; / 7</strong>', $html);
    }

    public function testBasicTextAndAttributeAreEscaped(): void
    {
        $html = $this->renderer->render($this->message([
            ['id' => 'root', 'component' => 'Text', 'text' => '<em>{{ 42 }}</em>'],
        ]));
        self::assertStringContainsString('&lt;em&gt;{{ 42 }}&lt;/em&gt;', $html);
        self::assertStringContainsString('data-a2ui-surface="a&quot;b"', $html);
    }

    public function testInvalidSiblingPreventsApplicationQueries(): void
    {
        $badge = $this->kernel->getContainer()->get(Badge::class);
        self::assertInstanceOf(Badge::class, $badge);
        $this->expectException(InvalidSurface::class);
        $this->expectExceptionMessage('Unsupported Basic component.');
        try {
            $this->renderer->render($this->message([
                ['id' => 'root', 'component' => 'Row', 'children' => ['a', 'b']],
                ['id' => 'a', 'component' => 'Badge', '@catalogId' => 'example.org:desk', 'period' => 7],
                ['id' => 'b', 'component' => 'Unknown'],
            ]));
        } finally {
            self::assertSame(0, $badge->calls);
        }
    }

    public function testCustomOptionsAreChecked(): void
    {
        $this->expectException(InvalidSurface::class);
        $this->expectExceptionMessage('Invalid custom component properties.');
        $this->renderer->render($this->message([
            ['id' => 'root', 'component' => 'Badge', '@catalogId' => 'example.org:desk', 'period' => 99],
        ]));
    }

    public function testConfiguredDepthLimitIsEnforced(): void
    {
        $items = [['id' => 'root', 'component' => 'Card', 'child' => 'n1']];
        for ($i = 1; $i < 6; ++$i) {
            $items[] = ['id' => 'n' . $i, 'component' => 'Card', 'child' => 'n' . ($i + 1)];
        }
        $items[] = ['id' => 'n6', 'component' => 'Text', 'text' => 'Too deep'];
        $this->expectException(InvalidSurface::class);
        $this->expectExceptionMessage('Excessive nesting');
        $this->renderer->render($this->message($items));
    }

    /** @param list<array<string, mixed>> $components */
    private function message(array $components): string
    {
        return json_encode(['version' => '1.0', 'createSurface' => [
            'surfaceId' => 'a"b',
            'catalogId' => 'https://a2ui.org/specification/v1_0/catalogs/basic/catalog.json',
            'components' => $components,
        ]], JSON_THROW_ON_ERROR);
    }
}

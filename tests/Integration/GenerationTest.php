<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\AI\SurfaceGeneratorInterface;
use Hrabosh\A2uiBundle\Catalog\CatalogInterface;
use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Hrabosh\A2uiBundle\Protocol\Surface;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\Model;
use Symfony\AI\Platform\Test\MockPlatformFactory;

final class GenerationTest extends TestCase
{
    private FixtureKernel $kernel;
    private CatalogInterface $catalog;

    protected function setUp(): void
    {
        $this->kernel = new FixtureKernel('test', true);
        $this->kernel->boot();
        $catalog = $this->kernel->getContainer()->get('fixture.catalog');
        self::assertInstanceOf(CatalogInterface::class, $catalog);
        $this->catalog = $catalog;
    }

    protected function tearDown(): void
    {
        $this->kernel->shutdown();
    }

    public function testSchemaRespectsCustomOptionsByCatalogWithoutLoadingContext(): void
    {
        $badge = $this->kernel->getContainer()->get(Badge::class);
        self::assertInstanceOf(Badge::class, $badge);
        $catalogs = $this->catalog->catalogs();
        self::assertSame(Surface::BASIC, $catalogs[0]['catalogId']);
        self::assertArrayNotHasKey('Button', $catalogs[0]['components']);
        self::assertSame('example.org:desk', $catalogs[1]['catalogId']);
        $schema = $this->schema();
        $encoded = json_encode($schema, JSON_THROW_ON_ERROR);
        self::assertStringContainsString('Days to include', $encoded);
        self::assertStringContainsString('Shows a reporting period.', $encoded);
        self::assertStringNotContainsString('NON_EXPORTED_DEFAULT', $encoded);
        self::assertStringNotContainsString('badge.html.twig', $encoded);

        $validator = new Validator();
        self::assertTrue($validator->validate($this->badge(['period' => 7]), $schema)->isValid());
        foreach ([[], ['period' => '7'], ['period' => 12], ['period' => 30, 'extra' => true],
            ['period' => 7, '@catalogId' => Surface::BASIC], ['period' => 7, 'id' => 'noRoot']] as $props) {
            self::assertFalse($validator->validate($this->badge($props), $schema)->isValid());
        }
        self::assertSame(0, $badge->calls);
    }

    public function testSchemaReflectsTheCurrentActionAllowlist(): void
    {
        $input = json_decode($this->feedback(), false, 64, JSON_THROW_ON_ERROR);
        $validator = new Validator();
        self::assertTrue($validator->validate($input, $this->schema(['feedback.preview', 'feedback.cancel']))->isValid());
        self::assertFalse($validator->validate($input, $this->schema(['feedback.preview']))->isValid());
        self::assertFalse($validator->validate($input, $this->schema())->isValid());
        $displayOnly = $this->badge(['period' => 7]);
        self::assertFalse($validator->validate($displayOnly, $this->schema(['feedback.preview']))->isValid());
    }

    public function testPlatformReceivesConfiguredModelAndCatalogWithoutExecutingTheComponent(): void
    {
        $json = json_encode($this->badge(['period' => 30]), JSON_THROW_ON_ERROR);
        $platform = MockPlatformFactory::createPlatform(static function (Model $model, mixed $payload) use ($json): string {
            self::assertSame('fixture-model', $model->getName());
            $messages = json_encode($payload, JSON_THROW_ON_ERROR);
            self::assertStringContainsString('reporting period', $messages);
            self::assertStringContainsString('dashboard request', $messages);
            self::assertStringNotContainsString('NON_EXPORTED_DEFAULT', $messages);

            return $json;
        });
        $this->kernel->getContainer()->set('fixture.platform', $platform);
        $badge = $this->kernel->getContainer()->get(Badge::class);
        self::assertInstanceOf(Badge::class, $badge);
        self::assertSame($json, $this->generator()->generate('dashboard request'));
        self::assertSame(0, $badge->calls);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function invalidResponses(): iterable
    {
        yield 'non-JSON' => ['Sorry', []];
        yield 'split batch' => ['dashboard', []];
        yield 'unrequested form' => ['feedback', []];
        yield 'disallowed event' => ['feedback', ['feedback.cancel']];
        yield 'missing root' => ['{"version":"1.0","createSurface":{"surfaceId":"a","catalogId":"' . Surface::BASIC . '"}}', []];
    }

    /** @param list<string> $actions */
    #[DataProvider('invalidResponses')]
    public function testModelOutputIsAlwaysChecked(string $response, array $actions): void
    {
        if (in_array($response, ['dashboard', 'feedback'], true)) {
            $response = file_get_contents(dirname(__DIR__, 2) . '/examples/' . $response . '.json');
            self::assertIsString($response);
        }
        $this->kernel->getContainer()->set('fixture.platform', MockPlatformFactory::createPlatform($response));
        $this->expectException(InvalidSurface::class);
        $this->generator()->generate('Make a dashboard', $actions);
    }

    private function generator(): SurfaceGeneratorInterface
    {
        $generator = $this->kernel->getContainer()->get('fixture.generator');
        self::assertInstanceOf(SurfaceGeneratorInterface::class, $generator);

        return $generator;
    }

    private function feedback(): string
    {
        $json = file_get_contents(dirname(__DIR__, 2) . '/examples/feedback.json');
        self::assertIsString($json);

        return $json;
    }

    /** @param list<string> $actions */
    private function schema(array $actions = []): \stdClass
    {
        $schema = json_decode(json_encode($this->catalog->schema($actions), JSON_THROW_ON_ERROR), false, 64, JSON_THROW_ON_ERROR);
        self::assertInstanceOf(\stdClass::class, $schema);

        return $schema;
    }

    /** @param array<string, mixed> $props */
    private function badge(array $props): object
    {
        return (object) ['version' => '1.0', 'createSurface' => (object) [
            'catalogId' => Surface::BASIC, 'surfaceId' => 'week',
            'components' => [(object) ($props + ['component' => 'Badge', 'id' => 'root', '@catalogId' => 'example.org:desk'])],
        ]];
    }
}

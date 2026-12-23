<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Unit;

use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Hrabosh\A2uiBundle\Protocol\Surface;
use Hrabosh\A2uiBundle\Protocol\SurfaceDecoder;
use Hrabosh\A2uiBundle\Rendering\TreeBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SurfaceTest extends TestCase
{
    private const array TEXT = ['id' => 'root', 'component' => 'Text', 'text' => 'Example'];

    /** @return iterable<string, array{string}> */
    public static function invalidDocuments(): iterable
    {
        yield 'malformed' => ['{'];
        yield 'scalar' => ['true'];
        yield 'empty batch' => ['[]'];
        yield 'object instead of batch' => ['{"0":{}}'];
        yield 'wrong protocol' => ['{"version":"0.9","createSurface":{}}'];
        yield 'no create' => ['{"version":"1.0","updateComponents":{"surfaceId":"s"}}'];
        yield 'missing catalog' => ['{"version":"1.0","createSurface":{"surfaceId":"s"}}'];
        $create = self::create([self::TEXT]);
        $update = ['version' => '1.0', 'updateDataModel' => ['surfaceId' => 's', 'value' => 'hi']];
        yield 'duplicate create' => [self::json([$create, $create])];
        yield 'unrelated surface' => [self::json([$create, [
            'version' => '1.0', 'updateDataModel' => ['surfaceId' => 'other', 'value' => (object) []],
        ]])];
        yield 'two operations' => [self::json($create + $update)];
        yield 'scalar root update' => [self::json([$create, $update])];
        yield 'too many messages' => [self::json(array_fill(0, 65, $create))];
        yield 'unknown surface field' => [self::json(self::create([self::TEXT], ['extra' => true]))];
        yield 'no components' => [self::json(self::create([]))];
        yield 'duplicate ID' => [self::json(self::create([self::TEXT, self::TEXT]))];
        yield 'malformed ID' => [self::json(self::create([['id' => 'a-b'] + self::TEXT]))];
        yield 'missing root' => [self::json(self::create([['id' => 'a'] + self::TEXT]))];
        yield 'unreachable' => [self::json(self::create([self::TEXT, ['id' => 'a'] + self::TEXT]))];
        yield 'shared child' => [self::json(self::create([
            ['id' => 'root', 'component' => 'Row', 'children' => ['a', 'a']],
            ['id' => 'a'] + self::TEXT,
        ]))];
        yield 'indirect cycle' => [self::json(self::create([
            ['id' => 'root', 'component' => 'Card', 'child' => 'a'],
            ['id' => 'a', 'component' => 'Column', 'children' => ['root']],
        ]))];
        foreach ([
            'unknown catalog' => ['@catalogId' => 'undeclared'] + self::TEXT,
            'unsupported field' => ['template' => 'page.html.twig'] + self::TEXT,
            'variant' => ['variant' => 'big'] + self::TEXT,
            'missing reference' => ['component' => 'Card', 'child' => 'absent'],
            'inline child' => ['component' => 'Row', 'children' => [self::TEXT]],
            'unknown type' => ['component' => 'Surface'],
            'binding with extra property' => ['text' => ['@path' => '/prop', 'extra' => 1]] + self::TEXT,
            'missing value' => ['text' => ['@path' => '/missing']] + self::TEXT,
            'text length' => ['text' => str_repeat('x', 8193)] + self::TEXT,
        ] as $case => $props) {
            yield $case => [self::json(self::create([['id' => 'root'] + $props]))];
        }
    }

    #[DataProvider('invalidDocuments')]
    public function testRejectsInvalidDocument(string $json): void
    {
        $this->expectException(InvalidSurface::class);
        (new TreeBuilder())->build((new SurfaceDecoder())->decode($json));
    }

    public function testReplacesComponentByIdAndSupportsForwardReferences(): void
    {
        $json = self::json([
            self::create([['id' => 'root', 'component' => 'Row', 'children' => ['a']]]),
            ['version' => '1.0', 'updateComponents' => [
                'surfaceId' => 's', 'components' => [['id' => 'a', 'component' => 'Divider']],
            ]],
            ['version' => '1.0', 'updateComponents' => [
                'surfaceId' => 's', 'components' => [['id' => 'a'] + self::TEXT],
            ]],
        ]);
        $tree = (new TreeBuilder())->build((new SurfaceDecoder())->decode($json));
        self::assertSame('Example', $tree->children[0]->props['text']);
    }

    public function testLimitAcrossBatches(): void
    {
        $this->expectException(InvalidSurface::class);
        $this->expectExceptionMessage('Too many components');
        (new SurfaceDecoder(maxComponents: 1))->decode(self::json([
            self::create([self::TEXT]),
            ['version' => '1.0', 'updateComponents' => [
                'surfaceId' => 's', 'components' => [['id' => 'other'] + self::TEXT],
            ]],
        ]));
    }

    public function testByteLimitBeforeDecoding(): void
    {
        $this->expectException(InvalidSurface::class);
        $this->expectExceptionMessage('too large');
        (new SurfaceDecoder(maxBytes: 2))->decode('123');
    }

    public function testNoStateLeaksBetweenRenders(): void
    {
        $decoder = new SurfaceDecoder();
        $builder = new TreeBuilder();
        $items = [['text' => ['@path' => '/label']] + self::TEXT];
        $first = $decoder->decode(self::json(self::create($items, ['dataModel' => ['label' => 'A']])));
        self::assertSame('A', $builder->build($first)->props['text']);
        $this->expectException(InvalidSurface::class);
        $builder->build($decoder->decode(self::json(self::create($items))));
    }

    /**
     * @param list<array<string, mixed>> $components
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private static function create(array $components, array $extra = []): array
    {
        return ['version' => '1.0', 'createSurface' => $extra + [
            'catalogId' => Surface::BASIC, 'surfaceId' => 's', 'components' => $components,
        ]];
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR);
    }
}

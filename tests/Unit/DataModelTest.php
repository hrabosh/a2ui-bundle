<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Unit;

use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Hrabosh\A2uiBundle\Protocol\DataModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DataModelTest extends TestCase
{
    public function testPointerEscapesAndListIndexes(): void
    {
        $model = new DataModel();
        $model->update('/a~1b/~0x', ['zero', 'one']);
        self::assertSame('one', $model->text((object) ['@path' => '/a~1b/~0x/1']));
    }

    public function testRootReplacementAndKeyDeletion(): void
    {
        $model = new DataModel();
        $model->update('/items/old', 'before');
        $model->update('/', (object) ['label' => 'after']);
        $binding = (object) ['@path' => '/label'];
        self::assertSame('after', $model->text($binding));
        $model->update('/label', null);
        $this->expectException(InvalidSurface::class);
        $model->text($binding);
    }

    public function testCannotDescendIntoScalarOnUpdate(): void
    {
        $model = new DataModel();
        $model->update('/label', 'literal');
        $this->expectException(InvalidSurface::class);
        $model->update('/label/nested', 'new');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidPaths(): iterable
    {
        yield 'relative' => ['label'];
        yield 'invalid escape' => ['/label~3'];
        yield 'null byte' => ["/label\0"];
        yield 'too deep' => [str_repeat('/x', 33)];
        yield 'too long' => ['/' . str_repeat('a', 1024)];
    }

    #[DataProvider('invalidPaths')]
    public function testInvalidPointer(string $path): void
    {
        $this->expectException(InvalidSurface::class);
        (new DataModel())->update($path, 'value');
    }
}

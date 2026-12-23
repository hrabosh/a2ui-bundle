<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\Attribute\AsA2uiDataSource;
use Hrabosh\A2uiBundle\Data\DataSourceInterface;

#[AsA2uiDataSource('orders')]
final class Orders implements DataSourceInterface
{
    public static int $instances = 0;
    private int $reads = 0;

    public function __construct()
    {
        ++self::$instances;
    }

    public function read(): array
    {
        return ['reads' => ++$this->reads];
    }
}

<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Doctrine;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Resource
{
    public function __construct(public string $permission)
    {
        if ('' === trim($permission)) {
            throw new \InvalidArgumentException('Resource permission cannot be empty.');
        }
    }
}

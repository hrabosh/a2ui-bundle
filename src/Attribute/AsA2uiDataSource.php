<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Attribute;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsA2uiDataSource extends AutoconfigureTag
{
    public const string TAG = 'hrabosh_a2ui.data_source';

    public function __construct(string $name)
    {
        parent::__construct(self::TAG, ['name' => $name]);
    }
}

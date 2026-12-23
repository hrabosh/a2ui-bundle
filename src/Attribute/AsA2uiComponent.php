<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Attribute;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsA2uiComponent extends AutoconfigureTag
{
    public const string TAG = 'hrabosh_a2ui.component';

    public function __construct(string $catalogId, string $name, string $template, string $description = '')
    {
        parent::__construct(self::TAG, ['catalog' => $catalogId, 'name' => $name, 'template' => $template, 'description' => $description]);
    }
}

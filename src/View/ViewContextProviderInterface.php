<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

interface ViewContextProviderInterface
{
    public function current(): ViewContext;
}

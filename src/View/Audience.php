<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

enum Audience: string
{
    case Personal = 'private';
    case Team = 'team';
    case Organization = 'organization';
}

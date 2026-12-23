<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Doctrine;

use Doctrine\ORM\Mapping as ORM;

/** @internal One private collection per tenant/user, with a second lock across concurrent writes. */
#[ORM\Entity]
#[ORM\Table(name: 'a2ui_view_library')]
final class ViewLibrary
{
    #[ORM\Version, ORM\Column(type: 'integer')]
    public int $version = 1;

    public function __construct(
        #[ORM\Id, ORM\Column(length: 64)]
        public readonly string $scope,
        #[ORM\Column(type: 'text', length: 4294967295)]
        public string $payload = '[]',
    ) {
    }
}

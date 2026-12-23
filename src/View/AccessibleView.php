<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

/** Rights are computed for the current member using the latest revision. */
final readonly class AccessibleView
{
    public function __construct(
        public SavedView $view,
        public Audience $audience,
        public bool $owner,
        public bool $membersCanEdit,
    ) {
    }

    public function canEdit(): bool
    {
        return $this->owner || $this->membersCanEdit;
    }
}

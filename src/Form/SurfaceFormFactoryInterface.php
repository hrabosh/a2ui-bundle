<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Form;

interface SurfaceFormFactoryInterface
{
    /**
     * Rebuild with the identical trusted snapshot and submission scope on POST.
     *
     * @param list<string> $actions allowed event names for the current actor
     */
    public function create(string $json, array $actions, string $scope): SurfaceForm;
}

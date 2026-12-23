<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

final class FilesystemViewStorage extends AbstractViewStorage
{
    private readonly AtomicFile $file;

    public function __construct(string $directory, int $maxViews = 100, int $maxVersions = 20, int $maxBytes = 65536)
    {
        parent::__construct($maxViews, $maxVersions, $maxBytes);
        $this->file = new AtomicFile($directory);
    }

    protected function access(string $key, ?\Closure $write): string
    {
        return $this->file->access('views:' . $key, $write);
    }
}

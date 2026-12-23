<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\View;

/** @internal Single-host durable state. The directory must be private and outside the web root. */
final readonly class AtomicFile
{
    public function __construct(private string $directory)
    {
    }

    /** @param null|\Closure(string): string $write */
    public function access(string $key, ?\Closure $write): string
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Cannot create storage directory.');
        }
        $path = $this->directory . '/' . hash('sha256', $key);
        $lock = fopen($path . '.lock', 'c');
        if (false === $lock) {
            throw new \RuntimeException('Cannot open lock.');
        }
        try {
            if (!flock($lock, null === $write ? LOCK_SH : LOCK_EX)) {
                throw new \RuntimeException('Cannot acquire lock.');
            }
            clearstatcache(true, $path);
            $value = is_file($path) ? file_get_contents($path) : '[]';
            if (false === $value) {
                throw new \RuntimeException('Cannot read storage.');
            }
            if (null === $write) {
                return $value;
            }
            $next = $write($value);
            $tmp = $path . '.tmp';
            if (strlen($next) !== file_put_contents($tmp, $next) || !rename($tmp, $path)) {
                throw new \RuntimeException('Cannot commit storage.');
            }

            return $next;
        } finally {
            fclose($lock);
        }
    }
}

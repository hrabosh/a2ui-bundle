<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Profiler;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;
use Symfony\Component\HttpKernel\DataCollector\LateDataCollectorInterface;

/** @phpstan-import-type Entry from Activity */
final class A2uiCollector extends DataCollector implements LateDataCollectorInterface
{
    public function __construct(private readonly Activity $activity)
    {
    }

    public function getName(): string
    {
        return 'a2ui';
    }

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        $this->lateCollect();
    }

    /** Capture work done inside StreamedResponse after kernel.response. */
    public function lateCollect(): void
    {
        $this->data = $this->activity->events();
    }

    /** @return list<Entry> */
    public function getEvents(): array
    {
        /** @var list<Entry> $events */
        $events = $this->data;

        return $events;
    }
}

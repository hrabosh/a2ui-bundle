<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Doctrine;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Hrabosh\A2uiBundle\View\AbstractViewStorage;
use Hrabosh\A2uiBundle\View\RevisionConflict;

final class DoctrineViewStorage extends AbstractViewStorage
{
    public function __construct(private readonly EntityManagerInterface $manager, int $maxViews = 100, int $maxVersions = 20, int $maxBytes = 65536)
    {
        parent::__construct($maxViews, $maxVersions, $maxBytes);
    }

    protected function access(string $key, ?\Closure $write): string
    {
        // Keep the host application's pending unit of work out of this flush.
        $em = new EntityManager($this->manager->getConnection(), $this->manager->getConfiguration());
        $library = $em->find(ViewLibrary::class, $key) ?? new ViewLibrary($key);
        if (null !== $write) {
            $library->payload = $write($library->payload);
            try {
                $em->persist($library);
                $em->flush();
            } catch (OptimisticLockException | UniqueConstraintViolationException $exception) {
                throw new RevisionConflict('Reload the latest version.', previous: $exception);
            }
        }

        return $library->payload;
    }
}

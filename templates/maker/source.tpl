<?= "<?php\n" ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

use Doctrine\ORM\EntityManagerInterface;
use Hrabosh\A2uiBundle\Attribute\AsA2uiDataSource;
use Hrabosh\A2uiBundle\Doctrine\DoctrineResource;
use Hrabosh\A2uiBundle\Doctrine\DoctrineSource;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

#[AsA2uiDataSource('<?= $key ?>')]
final class <?= $class_name ?> extends DoctrineResource
{
    public function __construct(
        private readonly EntityManagerInterface $manager,
        private readonly AuthorizationCheckerInterface $authorization,
    ) {
    }

    protected function source(): DoctrineSource
    {
        if (!$this->authorization->isGranted('A2UI_READ', \<?= $entity ?>::class)) {
            throw new \DomainException('Access denied.');
        }
        $scope = $this->manager->createQueryBuilder()
            ->select('item')->from(\<?= $entity ?>::class, 'item')
            ->where('1 = 0'); // Replace with your authorized tenant scope.

        return new DoctrineSource($scope, $this->authorization);
    }
}

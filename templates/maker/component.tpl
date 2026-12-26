<?= "<?php\n" ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

use Hrabosh\A2uiBundle\Attribute\AsA2uiComponent;
use Hrabosh\A2uiBundle\Component\ComponentInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

#[AsA2uiComponent(catalogId: 'app:custom', name: '<?= $name ?>', template: '<?= $template ?>')]
final class <?= $class_name ?> implements ComponentInterface
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('label')->setAllowedTypes('label', 'string');
    }

    public function getContext(array $options): array
    {
        return ['label' => $options['label']];
    }
}

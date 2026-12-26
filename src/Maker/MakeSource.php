<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Maker;

use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;

final class MakeSource extends AbstractMaker
{
    public static function getCommandName(): string
    {
        return 'make:a2ui:source';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a scoped A2UI data source for a Doctrine entity';
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->setDescription(self::getCommandDescription())->addArgument('name', InputArgument::REQUIRED, 'Entity short name');
    }

    public function configureDependencies(DependencyBuilder $dependencies): void
    {
        $dependencies->addClassDependency(\Doctrine\ORM\EntityManagerInterface::class, 'doctrine/orm');
        $dependencies->addClassDependency(\Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface::class, 'symfony/security-bundle');
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $name = $input->getArgument('name');
        if (!is_string($name) || !preg_match('/\A[A-Z][A-Za-z0-9]{0,47}\z/', $name)) {
            throw new \InvalidArgumentException('Use a short PascalCase name.');
        }
        $root = $generator->getRootNamespace();
        $templates = dirname(__DIR__, 2) . '/templates/maker/';
        $generator->generateClass($root . '\\A2ui\\' . $name . 'Source', $templates . 'source.tpl', [
            'entity' => $root . '\\Entity\\' . $name,
            'key' => strtolower($name),
        ]);
        $generator->writeChanges();
        $io->success('Add Field attributes and replace the empty scope with an authorized query.');
    }
}

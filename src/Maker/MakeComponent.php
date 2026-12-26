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

final class MakeComponent extends AbstractMaker
{
    public static function getCommandName(): string
    {
        return 'make:a2ui:component';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a custom A2UI component and Twig template';
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->setDescription(self::getCommandDescription())->addArgument('name', InputArgument::REQUIRED, 'Component short name');
    }

    public function configureDependencies(DependencyBuilder $dependencies): void
    {
        $dependencies->addClassDependency(\Symfony\Bundle\TwigBundle\TwigBundle::class, 'symfony/twig-bundle');
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $name = $input->getArgument('name');
        if (!is_string($name) || !preg_match('/\A[A-Z][A-Za-z0-9]{0,47}\z/', $name)) {
            throw new \InvalidArgumentException('Use a short PascalCase name.');
        }
        $root = $generator->getRootNamespace();
        $templates = dirname(__DIR__, 2) . '/templates/maker/';
        $template = 'a2ui/' . strtolower($name) . '.html.twig';
        $generator->generateClass($root . '\\A2ui\\' . $name . 'Component', $templates . 'component.tpl', [
            'name' => $name, 'template' => $template,
        ]);
        $generator->generateTemplate($template, $templates . 'twig.tpl');
        $generator->writeChanges();
        $io->success('Set your catalog ID and customize the template.');
    }
}

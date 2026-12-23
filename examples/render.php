<?php

declare(strict_types=1);

use Hrabosh\A2uiBundle\Protocol\SurfaceDecoder;
use Hrabosh\A2uiBundle\Rendering\TreeBuilder;
use Hrabosh\A2uiBundle\Rendering\TwigSurfaceRenderer;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

require dirname(__DIR__) . '/vendor/autoload.php';

// Standalone smoke test. In Symfony, inject SurfaceRendererInterface instead.
$loader = new FilesystemLoader();
$loader->addPath(dirname(__DIR__) . '/templates', 'HraboshA2ui');
$twig = new Environment($loader, ['strict_variables' => true, 'autoescape' => 'html']);
$renderer = new TwigSurfaceRenderer(new SurfaceDecoder(), new TreeBuilder(), $twig);
$json = file_get_contents(__DIR__ . '/dashboard.json');
if (false === $json) {
    throw new RuntimeException('Unable to read the example.');
}
echo $renderer->render($json);

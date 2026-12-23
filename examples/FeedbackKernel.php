<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Examples;

use Hrabosh\A2uiBundle\AI\SurfaceGeneratorInterface;
use Hrabosh\A2uiBundle\Form\SurfaceFormFactoryInterface;
use Hrabosh\A2uiBundle\HraboshA2uiBundle;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\AI\Platform\Test\MockPlatformFactory;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Twig\Environment;

/** Local, offline demonstration. Only the model response is scripted. */
final class FeedbackKernel extends Kernel
{
    use MicroKernelTrait;

    private const array EVENTS = ['feedback.preview', 'feedback.cancel'];

    public function getProjectDir(): string
    {
        return dirname(__DIR__) . '/var/demo';
    }

    /** @return iterable<BundleInterface> */
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new HraboshA2uiBundle();
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'offline-example-only',
            'form' => true,
            'session' => [
                'handler_id' => 'session.handler.native_file',
                'save_path' => '%kernel.cache_dir%/sessions',
            ],
            'csrf_protection' => true,
        ]);
        $container->extension('twig', ['default_path' => __DIR__]);
        $container->services()->set('demo.platform', PlatformInterface::class)
            ->factory([self::class, 'platform']);
        $container->extension('hrabosh_a2ui', [
            'forms' => true,
            'ai' => ['platform' => 'demo.platform', 'model' => 'offline-example'],
        ]);
    }

    public static function platform(): PlatformInterface
    {
        $json = file_get_contents(__DIR__ . '/feedback.json');
        if (false === $json) {
            throw new \RuntimeException('Unable to load feedback.json.');
        }

        return MockPlatformFactory::createPlatform($json);
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('feedback', '/')->controller([$this, 'feedback'])->methods(['GET', 'POST']);
    }

    public function feedback(
        Request $request,
        SurfaceGeneratorInterface $generator,
        SurfaceFormFactoryInterface $forms,
        Environment $twig,
    ): Response {
        $session = $request->getSession();
        if ($request->isMethod('GET')) {
            $session->set('snapshot', $generator->generate('Create a workshop feedback form.', self::EVENTS));
        }

        $snapshot = $session->get('snapshot');
        if (!is_string($snapshot)) {
            return new Response('Reload the demo to start a new form.', 409);
        }

        $form = $forms->create($snapshot, self::EVENTS, 'offline-demo-v1');
        $action = $form->handleRequest($request);
        if (null !== $action) {
            $session->remove('snapshot');

            return new JsonResponse($action);
        }

        return new Response(
            $twig->render('feedback.html.twig', ['form' => $form]),
            $request->isMethod('POST') ? 422 : 200,
        );
    }
}

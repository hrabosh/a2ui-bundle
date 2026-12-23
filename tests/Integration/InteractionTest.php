<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\AI\SurfaceGeneratorInterface;
use Hrabosh\A2uiBundle\Exception\InvalidSurface;
use Hrabosh\A2uiBundle\Form\SurfaceForm;
use Hrabosh\A2uiBundle\Form\SurfaceFormFactoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\Test\MockPlatformFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class InteractionTest extends TestCase
{
    private const array EVENTS = ['feedback.preview', 'feedback.cancel'];

    private FixtureKernel $kernel;
    private SurfaceFormFactoryInterface $forms;
    private string $json;

    protected function setUp(): void
    {
        $this->kernel = new FixtureKernel('test', true);
        $this->kernel->boot();
        $container = $this->kernel->getContainer();
        $stack = $container->get('fixture.stack');
        self::assertInstanceOf(RequestStack::class, $stack);
        $request = Request::create('/feedback');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack->push($request);
        $forms = $container->get('fixture.forms');
        self::assertInstanceOf(SurfaceFormFactoryInterface::class, $forms);
        $this->forms = $forms;
        $json = file_get_contents(dirname(__DIR__, 2) . '/examples/feedback.json');
        self::assertIsString($json);
        $this->json = $json;
    }

    protected function tearDown(): void
    {
        $this->kernel->shutdown();
    }

    public function testFullRoundTripFromModelThroughTwigToOutboundEvent(): void
    {
        $container = $this->kernel->getContainer();
        $container->set('fixture.platform', MockPlatformFactory::createPlatform($this->json));
        $generator = $container->get('fixture.generator');
        self::assertInstanceOf(SurfaceGeneratorInterface::class, $generator);
        $json = $generator->generate('Create feedback form', self::EVENTS);
        $initial = $this->forms->create($json, self::EVENTS, 'actor:7');
        self::assertNull($initial->handleRequest(Request::create('/feedback')));
        self::assertFalse($initial->isSubmitted());
        [$name, $token] = $this->credentials($initial);
        $form = $this->forms->create($json, self::EVENTS, 'actor:7');
        $action = $form->handleRequest(Request::create('/feedback', 'POST', [$name => [
            '_token' => $token, 'input_note' => 'Děkuji', 'input_reply' => '1', 'submit_preview' => '',
        ]]));

        self::assertNotNull($action);
        self::assertSame('feedback.preview', $action->name);
        self::assertSame('preview', $action->sourceComponentId);
        self::assertSame('workshop', $action->surfaceId);
        self::assertSame(['message' => 'Děkuji', 'reply' => true], $action->context);
        $encoded = json_encode($action, JSON_THROW_ON_ERROR);
        self::assertStringContainsString('"version":"1.0"', $encoded);
        self::assertStringContainsString('"timestamp":', $encoded);
        self::assertStringNotContainsString('_token', $encoded);
    }

    public function testOnlyClickedContextIsSent(): void
    {
        $form = $this->forms->create($this->json, self::EVENTS, 'scope');
        [$name, $token] = $this->credentials($form);
        $action = $form->handleRequest(Request::create('/', 'POST', [$name => [
            '_token' => $token, 'input_note' => 'unsent', 'submit_cancel' => '',
        ]]));
        self::assertNotNull($action);
        self::assertSame('feedback.cancel', $action->name);
        self::assertStringContainsString('"context":{}', json_encode($action, JSON_THROW_ON_ERROR));
    }

    public function testShortTextEmptyStringAndUncheckedBox(): void
    {
        $json = str_replace(['"longText"', 'What could we improve?'], ['"shortText"', '<em>Feedback</em>'], $this->json);
        $form = $this->forms->create($json, self::EVENTS, 'scope');
        $html = $form->render();
        self::assertStringContainsString('type="text"', $html);
        self::assertStringContainsString('&lt;em&gt;Feedback&lt;/em&gt;', $html);
        [$name, $token] = $this->credentials($form);
        $action = $form->handleRequest(Request::create('/', 'POST', [$name => [
            '_token' => $token, 'input_note' => '', 'submit_preview' => '',
        ]]));
        self::assertSame(['message' => '', 'reply' => false], $action?->context);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidSubmissions(): iterable
    {
        yield 'invalid token' => [['_token' => 'invalid']];
        yield 'missing token' => [['_token' => null]];
        yield 'two buttons' => [['submit_cancel' => '']];
        yield 'no button' => [['submit_preview' => null]];
        yield 'unrelated field' => [['extra' => 'value']];
        yield 'unexpected checkbox' => [['input_reply' => 'yes']];
        yield 'wrong text type' => [['input_note' => ['a']]];
        yield 'missing field' => [['input_note' => null]];
        yield 'oversize text' => [['input_note' => str_repeat('x', 8193)]];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidSubmissions')]
    public function testInvalidPostEmitsNoAction(array $overrides): void
    {
        $form = $this->forms->create($this->json, self::EVENTS, 'scope');
        [$name, $token] = $this->credentials($form);
        $data = array_filter(
            $overrides + ['_token' => $token, 'input_note' => 'OK', 'submit_preview' => ''],
            static fn (mixed $value): bool => null !== $value
        );
        self::assertNull($form->handleRequest(Request::create('/', 'POST', [$name => $data])));
        self::assertTrue($form->isSubmitted());
    }

    public function testCsrfTokenIsSpecificToScopeAndSnapshot(): void
    {
        [, $original] = $this->credentials($this->forms->create($this->json, self::EVENTS, 'scope'));
        foreach ([[$this->json, 'other'], [str_replace('Preview', 'Show', $this->json), 'scope']] as [$json, $scope]) {
            $form = $this->forms->create($json, self::EVENTS, $scope);
            [$name] = $this->credentials($form);
            self::assertNull($form->handleRequest(Request::create('/', 'POST', [$name => [
                '_token' => $original, 'input_note' => 'OK', 'submit_preview' => '',
            ]])));
            self::assertTrue($form->isSubmitted());
        }
    }

    /** @return iterable<string, array{string,string}> */
    public static function invalidSurfaces(): iterable
    {
        yield 'unknown event' => ['feedback.cancel', 'unregistered'];
        yield 'invisible context' => ['"reply": {"@path": "/feedback/reply"}', '"reply": {"@path": "/hidden"}'];
        yield 'wrong field type' => ['"reply": false', '"reply": "false"'];
        yield 'input without binding' => ['"value": {"@path": "/feedback/note"}', '"value": "literal"'];
        yield 'unsupported input' => ['longText', 'obscured'];
        yield 'custom submission target' => ['"action":', '"formaction": "elsewhere", "action":'];
        yield 'literal context' => ['"message": {"@path": "/feedback/note"}', '"message": "other"'];
    }

    #[DataProvider('invalidSurfaces')]
    public function testRejectsUnsupportedInteractions(string $from, string $to): void
    {
        $this->expectException(InvalidSurface::class);
        $this->forms->create(str_replace($from, $to, $this->json), self::EVENTS, 'scope');
    }

    /** @return array{string, string} */
    private function credentials(SurfaceForm $form): array
    {
        $document = \Dom\HTMLDocument::createFromString($form->render(), LIBXML_NOERROR, 'UTF-8');
        $name = $document->querySelector('form')?->getAttribute('name');
        $token = $document->querySelector('input[type="hidden"]')?->getAttribute('value');
        self::assertIsString($name);
        self::assertIsString($token);
        self::assertNotSame('', $token);

        return [$name, $token];
    }
}

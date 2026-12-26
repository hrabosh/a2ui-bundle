<?php

declare(strict_types=1);

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;

require dirname(__DIR__) . '/vendor/autoload.php';

$validator = new Validator();
$directory = $argv[1] ?? throw new InvalidArgumentException('Pass the official v1_0/json directory.');
foreach (['common_types', 'agent_to_renderer'] as $name) {
    ($validator->resolver() ?? throw new LogicException('Missing schema resolver.'))->registerFile('https://a2ui.org/specification/v1_0/' . $name . '.json', $directory . '/' . $name . '.json');
}
$schema = 'https://a2ui.org/specification/v1_0/agent_to_renderer.json';
foreach (['dashboard', 'feedback'] as $example) {
    $payload = json_decode((string) file_get_contents(__DIR__ . '/../examples/' . $example . '.json'), false, 512, JSON_THROW_ON_ERROR);
    foreach (is_array($payload) ? $payload : [$payload] as $message) {
        $error = $validator->validate($message, $schema)->error();
        if (null !== $error) {
            throw new RuntimeException($example . ' ' . json_encode((new ErrorFormatter())->format($error), JSON_THROW_ON_ERROR));
        }
    }
}
if ($validator->validate((object) ['version' => '0.8', 'createSurface' => new stdClass()], $schema)->isValid()) {
    throw new RuntimeException('Negative protocol control accepted.');
}
echo "A2UI 1.0 message envelopes passed.\n";

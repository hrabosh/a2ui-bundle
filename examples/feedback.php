<?php

declare(strict_types=1);

use Hrabosh\A2uiBundle\Examples\FeedbackKernel;
use Symfony\Component\HttpFoundation\Request;

require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/FeedbackKernel.php';

$request = Request::createFromGlobals();
if ('cli-server' === PHP_SAPI && '/a2ui.css' === $request->getPathInfo()) {
    return false;
}

$kernel = new FeedbackKernel('demo', true);
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);

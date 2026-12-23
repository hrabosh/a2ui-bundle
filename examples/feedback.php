<?php

declare(strict_types=1);

use Hrabosh\A2uiBundle\Examples\FeedbackKernel;
use Symfony\Component\HttpFoundation\Request;

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Missing dependencies. Stop the server and run docker compose up --build in the project root,\n"
        . "or run composer install with PHP 8.5+ before starting the server.\n";

    return;
}

require $autoload;
require __DIR__ . '/FeedbackKernel.php';

$request = Request::createFromGlobals();
if ('cli-server' === PHP_SAPI && '/a2ui.css' === $request->getPathInfo()) {
    return false;
}

$kernel = new FeedbackKernel('demo', true);
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);

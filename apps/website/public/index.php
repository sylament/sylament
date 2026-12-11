<?php

declare(strict_types=1);

use Sylament\Website\Example\ExampleClassLoader;
use Sylament\Website\Kernel;
use Symfony\Component\HttpFoundation\Request;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$sourceRoot = realpath(getenv('SYLAMENT_DOCS_SOURCE') ?: dirname(__DIR__, 3) . '/docs/public');

if ($sourceRoot === false || ! is_dir($sourceRoot)) {
    throw new RuntimeException('The docs source root is not a directory.');
}

$classMap = getenv('SYLAMENT_DOCS_CLASS_MAP');

if (is_string($classMap) && is_readable($classMap)) {
    /** @var array<lowercase-string, array{class: class-string, file: string, parent: ?string, abstract: bool, codeOnly: bool, framed: bool}> $map */
    $map = require $classMap;

    ExampleClassLoader::registerMap($sourceRoot, $map);
} else {
    ExampleClassLoader::register($sourceRoot);
}

// Only the Worker reaches the server, so every forwarded header comes from it.
Request::setTrustedProxies(['0.0.0.0/0', '::/0'], Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT);

$kernel = new Kernel($sourceRoot, 'prod', false);
$request = Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);

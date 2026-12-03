<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;
use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

// `composer test:dependencies` analyses one package per run, naming it in SYLAMENT_PACKAGE (docs/internals/dependencies.md).
$package = getenv('SYLAMENT_PACKAGE') ?: throw new LogicException('Run composer test:dependencies, which names the package to analyse.');
$manifest = json_decode((string) file_get_contents(__DIR__ . "/packages/{$package}/composer.json"), true, flags: JSON_THROW_ON_ERROR);
$named = array_merge(array_keys($manifest['require'] ?? []), array_keys($manifest['suggest'] ?? []));
$in = static fn(array $packages): bool => in_array($package, $packages, true);

// The root autoload maps every package to packages/*/src, outside vendor/, where the analyser would read a sibling as this
// package's own code; resolve each sibling through vendor/sylament, so an undeclared one is reported by name.
foreach (ClassLoader::getRegisteredLoaders() as $vendor => $loader) {
    foreach (glob("{$vendor}/sylament/*/src") ?: [] as $source) {
        $sibling = basename(dirname($source));

        if ($sibling !== $package) {
            $loader->setPsr4('Sylament\\' . ucfirst($sibling) . '\\', $source);
        }
    }
}

$config = new Configuration();

// The deliberate omissions of .claude/rules/manifests.md: each is guaranteed by a package the importer requires.
$omitted = [
    'doctrine/collections' => ['actions', 'tables'],
    'doctrine/dbal' => ['actions', 'tables'],
    'doctrine/persistence' => ['actions', 'panels', 'schemas', 'tables'],
    'league/flysystem' => ['tables'],
    'psr/container' => ['panels', 'support'],
    'psr/log' => ['tables'],
    'symfony/config' => ['forms', 'panels', 'support'],
    'symfony/dependency-injection' => ['actions', 'forms', 'notifications', 'panels', 'schemas', 'support', 'tables'],
    'symfony/http-kernel' => ['actions', 'panels', 'schemas', 'support'],
    'symfony/type-info' => ['schemas'],
    'symfony/ux-icons' => ['panels'],
    'twig/twig' => ['actions', 'forms', 'notifications', 'panels', 'schemas', 'tables'],
    // Filament's laravel/framework declares global functions the analyser mistakes for our class and helper names (action(), blank()).
    'laravel/framework' => ['actions', 'support'],
];

// The global SortDirection enum is native from PHP 8.6; below it the analyser finds Filament's league/csv polyfill first.
if (PHP_VERSION_ID < 80600) {
    $omitted['league/csv'] = ['schemas', 'tables'];
}

foreach ($omitted as $name => $packages) {
    $in($packages) && $config->ignoreErrorsOnPackage($name, [ErrorType::SHADOW_DEPENDENCY]);
}

// Test tooling src/Testing imports, and the console src/Commands imports behind the suggested MakerBundle.
$scoped = [
    'phpunit/phpunit' => [['actions', 'forms', 'notifications', 'schemas', 'tables'], 'Testing'],
    'symfony/dom-crawler' => [['tables'], 'Testing'],
    'symfony/framework-bundle' => [['actions'], 'Testing'],
    'symfony/console' => [['support'], 'Commands'],
];

foreach ($scoped as $name => [$packages, $directory]) {
    $in($packages) && $config->ignoreErrorsOnPackageAndPath($name, __DIR__ . "/packages/{$package}/src/{$directory}", [ErrorType::SHADOW_DEPENDENCY]);
}

// The guarded optionals of docs/internals/dependencies.md, exempt only while the manifest names them, so a dropped suggest
// reports its use and a move into require reports the exemption as unused.
$guarded = [
    'league/commonmark' => ['tables'],
    'league/flysystem' => ['support'],
    'sylament/notifications' => ['actions'],
    'sylament/tables' => ['actions'],
    'symfony/maker-bundle' => ['forms', 'panels', 'schemas', 'support', 'tables'],
    'symfony/security-core' => ['forms'],
    'symfony/ux-turbo' => ['panels'],
];

foreach ($guarded as $name => $packages) {
    $in($packages) && in_array($name, $named, true) && $config->ignoreErrorsOnPackage($name, [ErrorType::SHADOW_DEPENDENCY]);
}

// Requirements no PHP symbol shows: a catalogue's loader and formatter, a Twig tag, the JavaScript a dist file imports,
// and panels' requirement of every package (manifests.md).
$unused = [
    'ext-intl' => ['actions', 'forms', 'notifications', 'schemas', 'support'],
    'sylament/infolists' => ['panels'],
    'sylament/widgets' => ['panels'],
    'symfony/asset' => ['panels'],
    'symfony/html-sanitizer' => ['notifications'],
    'symfony/stimulus-bundle' => ['forms', 'support'],
    'symfony/translation' => ['notifications'],
    'symfony/ux-live-component' => ['support'],
    'symfony/ux-twig-component' => ['forms', 'schemas'],
    'symfony/yaml' => ['actions', 'forms', 'notifications', 'panels', 'schemas', 'support', 'tables'],
];

foreach ($unused as $name => $packages) {
    if ($in($packages)) {
        str_starts_with($name, 'ext-')
            ? $config->ignoreErrorsOnExtension($name, [ErrorType::UNUSED_DEPENDENCY])
            : $config->ignoreErrorsOnPackage($name, [ErrorType::UNUSED_DEPENDENCY]);
    }
}

// service(), param() and their kin live in a file the container's loader includes, never one Composer autoloads.
if ($in(['forms', 'notifications', 'panels', 'schemas', 'support', 'tables'])) {
    $config->ignoreUnknownFunctionsRegex('~^Symfony\\\\Component\\\\DependencyInjection\\\\Loader\\\\Configurator\\\\~');
}

return $config;

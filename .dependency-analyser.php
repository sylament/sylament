<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

// `composer test:dependencies` analyzes one package per run, naming it in SYLAMENT_PACKAGE (docs/internals/dependencies.md).
$package = getenv('SYLAMENT_PACKAGE') ?: throw new LogicException('Run composer test:dependencies, which names the package to analyze.');
$manifest = json_decode((string) file_get_contents(__DIR__ . "/packages/{$package}/composer.json"), true, flags: JSON_THROW_ON_ERROR);

// The exemptions are rules every package shares, so one a package has no use for is no error.
$config = new Configuration()->disableReportingUnmatchedIgnores();

// The package's own classes autoload through vendor/sylament like a sibling's.
$config->ignoreErrorsOnPackage("sylament/{$package}", [ErrorType::SHADOW_DEPENDENCY]);

// A suggested package is used only by code an application opts into: a guarded integration, the testing API, the makers.
$config->ignoreErrorsOnPackages(array_keys($manifest['suggest'] ?? []), [ErrorType::SHADOW_DEPENDENCY]);

// Filament's laravel/framework declares global functions the analyser mistakes for ours (action(), blank()), and below
// PHP 8.6 its league/csv supplies the global SortDirection enum before symfony/polyfill-php86 does.
$config->ignoreErrorsOnPackages(['laravel/framework', 'league/csv'], [ErrorType::SHADOW_DEPENDENCY]);

// Requirements no PHP symbol shows: a catalogue's loader and formatter, a template's tags, filters and functions, the
// service tags only a bundle collects, the JavaScript a dist file imports, a polyfill, the disk an image column reads
// through support's registry, and panels' requirement of every package.
$config->ignoreErrorsOnExtension('ext-intl', [ErrorType::UNUSED_DEPENDENCY]);
$config->ignoreErrorsOnPackages([
    'league/flysystem',
    'sylament/infolists',
    'sylament/widgets',
    'symfony/asset',
    'symfony/framework-bundle',
    'symfony/html-sanitizer',
    'symfony/polyfill-php86',
    'symfony/stimulus-bundle',
    'symfony/translation',
    'symfony/twig-bridge',
    'symfony/twig-bundle',
    'symfony/ux-live-component',
    'symfony/ux-twig-component',
    'symfony/yaml',
], [ErrorType::UNUSED_DEPENDENCY]);

// An entry's `action()` is read by the wrapper's template alone.
if ($package === 'infolists') {
    $config->ignoreErrorsOnPackage('sylament/actions', [ErrorType::UNUSED_DEPENDENCY]);
}

// service(), param() and their kin live in a file the container's loader includes, never one Composer autoloads.
$config->ignoreUnknownFunctionsRegex('~^Symfony\\\\Component\\\\DependencyInjection\\\\Loader\\\\Configurator\\\\~');

return $config;

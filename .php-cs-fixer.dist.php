<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

return new Config()
    ->setRiskyAllowed(true)
    ->setUnsupportedPhpVersionAllowed(true)
    ->setRules([
        '@PER-CS3.0' => true,
        '@PER-CS3.0:risky' => true,
        'declare_strict_types' => true,
        'explicit_string_variable' => true,
        'no_superfluous_phpdoc_tags' => true,
        'phpdoc_param_order' => true,
        'array_push' => true,
        'fully_qualified_strict_types' => true,
        'global_namespace_import' => [
            'import_classes' => true,
            'import_constants' => true,
            'import_functions' => true,
        ],
        'mb_str_functions' => true,
        'modernize_types_casting' => true,
        'method_argument_space' => [
            'attribute_placement' => 'ignore',
        ],
        'no_superfluous_elseif' => true,
        'no_useless_else' => true,
        'no_unused_imports' => true,
        'ordered_imports' => [
            'imports_order' => ['class', 'function', 'const'],
            'sort_algorithm' => 'alpha',
        ],
        'ordered_interfaces' => true,
        'ordered_traits' => true,
        'self_accessor' => true,
        'self_static_accessor' => true,
        'strict_comparison' => true,
        'increment_style' => [
            'style' => 'post',
        ],
    ])
    ->setFinder(
        new Finder()
            ->in(__DIR__ . '/apps/website/config')
            ->in(__DIR__ . '/apps/website/src')
            ->in(__DIR__ . '/packages/*/src')
            ->in(__DIR__ . '/docs/public')
            ->in(__DIR__ . '/tests')
    );

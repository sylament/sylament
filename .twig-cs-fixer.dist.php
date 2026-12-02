<?php

declare(strict_types=1);

use TwigCsFixer\Config\Config;
use TwigCsFixer\File\Finder;
use TwigCsFixer\Rules\Delimiter\EndBlockNameRule;
use TwigCsFixer\Rules\File\FileExtensionRule;
use TwigCsFixer\Rules\Function\IncludeFunctionRule;
use TwigCsFixer\Rules\Function\NamedArgumentNameRule;
use TwigCsFixer\Rules\Node\ForbiddenFilterRule;
use TwigCsFixer\Rules\Node\ForbiddenFunctionRule;
use TwigCsFixer\Rules\Node\ValidConstantFunctionRule;
use TwigCsFixer\Rules\Operator\OperatorSpacingRule;
use TwigCsFixer\Rules\Variable\VariableNameRule;

$config = new Config();

// Naming rules cannot be auto-fixed, so they are off unless the config allows them; the
// config's switch overrides the ruleset's when the config is resolved.
$config->allowNonFixableRules();

$config->getRuleset()
    ->removeRule(IncludeFunctionRule::class)
    // A spread binds to its operand: `...(x ? y : {})`, never `... (x ? y : {})`.
    ->overrideRule(new OperatorSpacingRule(
        afterOverride: ['...' => 0],
    ))
    // camelCase, not the rules' snake_case default: template variables mirror the PHP
    // API they are passed from. `overrideRule` is required — both rules already ship in
    // the Twig standard, and `addRule` would leave the snake_case original in place.
    ->overrideRule(new VariableNameRule(VariableNameRule::CAMEL_CASE))
    ->overrideRule(new NamedArgumentNameRule(NamedArgumentNameRule::CAMEL_CASE))
    // A `constant()` argument is a hardcoded FQCN string that PHPStan cannot see and a
    // namespace move breaks silently. This is the only check in the toolchain that reads it.
    ->addRule(new ValidConstantFunctionRule())
    // One attribute implementation: sy_attrs() and sy_classes(), never twig/html-extra's
    // helpers, which are not a declared dependency and no consumer app must register.
    ->addRule(new ForbiddenFunctionRule(['html_attr', 'html_classes']))
    ->addRule(new EndBlockNameRule())
    // `sy_markup()` is the one way to print markup unescaped, so a second route stays closed.
    ->addRule(new ForbiddenFilterRule(['raw']))
    ->addRule(new FileExtensionRule());

return $config->setFinder(
    new Finder()
        ->in(__DIR__ . '/packages')
        ->path('#/templates/#')
        ->append(new Finder()->in(__DIR__ . '/tests/Fixtures/templates'))
        ->append(new Finder()->in(__DIR__ . '/tests/Fixtures/templates_overrides'))
        ->append(new Finder()->in(__DIR__ . '/tests/Fixtures/templates_overrides_live_shell'))
        ->append(new Finder()->in(__DIR__ . '/apps/website/templates'))
        ->append(new Finder()->in(__DIR__ . '/docs/public'))
);

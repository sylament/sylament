<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Tests\Architecture\Templates\TemplateBlocks;
use Twig\Environment;

/**
 * Architectural convention test for the block scheme: a block a shipped template declares that its parent does not
 * is named `<template>_<region>`, the template's directory snake-cased, and no underscore-named block sits inside a
 * component tag's body, which compiles into the tag's embedded template where an application's override of it is
 * silently ignored; the reasoning is in docs/internals/templates.md.
 */

it('names every shipped block by its template and declares none inside a component tag body', function (): void {
    /** @var Environment $twig */
    $twig = $this::getContainer()->get('twig');

    $templates = TemplateBlocks::shipped();

    expect($templates)->not->toBe([])
        ->and(TemplateBlocks::violations($twig, TemplateBlocks::packagesDirectory(), $templates, [...TemplateBlocks::SLOT_BLOCKS, ...TemplateBlocks::UNRENAMED_PAGE_BLOCKS]))->toBe([]);
});

it('spots a block off the scheme, a block inside a tag body at any depth, and an exemption nothing uses', function (): void {
    /** @var Environment $twig */
    $twig = $this::getContainer()->get('twig');

    expect(TemplateBlocks::violations($twig, __DIR__ . '/../Fixtures/templates', ['support/BlockScheme/index.html.twig'], ['support/BlockScheme/index.html.twig' => ['footer']]))->toBe([
        'support/BlockScheme/index.html.twig: block "header" is not named block_scheme_<region>',
        'support/BlockScheme/index.html.twig: block "block_scheme_content" sits inside a component tag\'s body, where Twig ignores its override; capture it with {% set %} before the tag',
        'support/BlockScheme/index.html.twig: block "block_scheme_nested" sits inside a component tag\'s body, where Twig ignores its override; capture it with {% set %} before the tag',
        'support/BlockScheme/index.html.twig: the exempted block "footer" is not declared off the scheme, so its exemption goes',
    ]);
});

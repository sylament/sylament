<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use LogicException;
use Sylament\Tests\Architecture\Documentation\CustomizationReference;
use Twig\Environment;

/**
 * Convention test for the customization pages, which list some kinds of names whole: each render-hook constant, block,
 * controller identifier, live action and token table equals, both ways, the names the code declares, and every class
 * css.md and every key translations.md names still exists. Nothing else ties a public table to the templates, the
 * manifests or the stylesheet, so a new block or position would otherwise be missing from its page silently. It
 * compares names, never the text beside them.
 */

it("lists under each render-hook class's section exactly its constants", function (): void {
    $page = 'customization/render-hooks.md';

    expect(CustomizationReference::hookMismatches($page, CustomizationReference::page($page), CustomizationReference::hookConstants()))->toBe([]);
});

it("lists under each package's sections exactly the blocks its templates declare", function (): void {
    /** @var Environment $twig */
    $twig = $this::getContainer()->get('twig');
    $page = 'customization/templates.md';

    expect(CustomizationReference::blockMismatches($page, CustomizationReference::page($page), CustomizationReference::declaredBlocks($twig), [
        'page_content' => 'panels/pages.md#rendering-the-page-from-a-template',
    ], CustomizationReference::page(...)))->toBe([]);
});

it("lists exactly the identifiers of the packages' controllers", function (): void {
    $page = 'customization/javascript.md';

    expect(CustomizationReference::identifierMismatches($page, CustomizationReference::page($page), CustomizationReference::controllerIdentifiers()))->toBe([]);
});

it('lists every live action another page does not home, and only live actions', function (): void {
    $page = 'customization/javascript.md';

    expect(CustomizationReference::liveActionMismatches($page, CustomizationReference::page($page), CustomizationReference::liveActions(), [
        'callSchemaComponentMethod' => 'customization/javascript.md#calling-an-exposed-method-from-a-controller',
        'create' => 'panels/create-record.md#changing-the-forms-buttons',
        'save' => 'panels/edit-record.md#changing-the-forms-buttons',
        'uploadSchemaComponentFile' => 'customization/javascript.md#uploading-a-file-from-a-controller',
    ], CustomizationReference::page(...)))->toBe([]);
});

it('names exactly the tokens core.css declares, the palettes excepted', function (): void {
    $page = 'customization/css.md';

    expect(CustomizationReference::tokenMismatches($page, CustomizationReference::page($page), CustomizationReference::tokens()))->toBe([]);
});

it('names only classes a shipped file writes', function (): void {
    $page = 'customization/css.md';

    expect(CustomizationReference::classMismatches($page, CustomizationReference::page($page), CustomizationReference::classSources()))->toBe([]);
});

it("lists only keys its section's domain holds", function (): void {
    $page = 'customization/translations.md';

    expect(CustomizationReference::keyMismatches($page, CustomizationReference::page($page), CustomizationReference::catalogueKeys()))->toBe([]);
});

it('rejects a planted name the code lacks, reports one the page lacks, and refuses a row it cannot read', function (): void {
    $hooks = <<<'MD'
        ## Table positions

        `Sylament\Tables\Twig\TablesRenderHook` names every position a table draws.

        | Constant | Where it renders |
        | --- | --- |
        | `HEADER_BEFORE` | Before the heading |
        | `HEADER_BEFOR` | Nowhere |
        MD;
    $blocks = <<<'MD'
        ## Overriding a page's header and footer

        A page's header is the `page_header` block of `@SylamentPanels/partials/Page/index.html.twig`.

        | Block | What it wraps |
        | --- | --- |
        | `page_header` | The header band |
        | `page_content` | The page's content |
        MD;
    $pages = static fn(string $path): string => "## Rendering the page from a template\n\nThe template fills its block.\n";
    $javascript = <<<'MD'
        ## Calling Sylament's live actions from your markup

        | Live action | What it does |
        | --- | --- |
        | `mountAction()` | Mounts the action |
        | `mountActon()` | Nothing |

        ## Controller identifiers

        | Identifier | Where it runs |
        | --- | --- |
        | `sylament--support--modal` | Each modal |
        | `sylament--support--modl` | Nothing |
        MD;
    $css = <<<'MD'
        A `sy-btn` button reads `--sy-radius-lg`, `--sy-radius-2xl` and `--sy-primary-600`, and a `sy-ta-cell-<name>` cell is no `sy-bttn`.
        MD;
    $translations = <<<'MD'
        ## Texts of the tables package

        The `sylament-tables` domain holds the texts of a table.

        | Key | Where it shows |
        | --- | --- |
        | `table.empty.heading` | The heading of an empty table |
        | `table.empty.headng` | Nowhere |
        MD;

    expect(CustomizationReference::hookMismatches('hooks.md', $hooks, ['TablesRenderHook' => ['HEADER_BEFORE', 'HEADER_AFTER'], 'ActionsRenderHook' => ['MODAL_SCHEMA_BEFORE']]))->toBe([
        'hooks.md#table-positions: lists `HEADER_BEFOR`, which TablesRenderHook lacks',
        'hooks.md#table-positions: lacks `HEADER_AFTER` of TablesRenderHook',
        'hooks.md: no section names ActionsRenderHook, so none lists its constants',
    ])
        ->and(CustomizationReference::blockMismatches('templates.md', $blocks, ['panels' => ['page_header', 'page_footer', 'page_content']], ['page_content' => 'panels/pages.md#rendering-the-page-from-a-template'], $pages))->toBe([
            'templates.md: lacks `page_footer` of the panels templates',
            'templates.md: lists `page_content`, which panels/pages.md#rendering-the-page-from-a-template homes',
            'panels/pages.md#rendering-the-page-from-a-template: names no `page_content` there',
        ])
        ->and(CustomizationReference::liveActionMismatches('javascript.md', $javascript, ['callMountedAction', 'create', 'mountAction'], ['create' => 'panels/create-record.md#changing-the-forms-buttons', 'save' => 'panels/edit-record.md#changing-the-forms-buttons'], static fn(string $path): string => "## Changing the form's buttons\n\n`create()` and `save()` submit the form.\n"))->toBe([
            "javascript.md#calling-sylaments-live-actions-from-your-markup: lists `mountActon()`, which no #[LiveAction] method is",
            'javascript.md: lacks the live action `callMountedAction()`',
            'panels/edit-record.md#changing-the-forms-buttons: homes `save`, which the code no longer declares',
        ])
        ->and(CustomizationReference::identifierMismatches('javascript.md', $javascript, ['sylament--support--modal', 'sylament--support--theme']))->toBe([
            "javascript.md#controller-identifiers: lists `sylament--support--modl`, which the packages' controllers lack",
            "javascript.md: lacks `sylament--support--theme` of the packages' controllers",
        ])
        ->and(CustomizationReference::tokenMismatches('css.md', $css, ['--sy-radius-lg', '--sy-spacing']))->toBe([
            "css.md: lists `--sy-radius-2xl`, which core.css's theme `:root` lacks",
            "css.md: lacks `--sy-spacing` of core.css's theme `:root`",
        ])
        ->and(CustomizationReference::classMismatches('css.md', $css, "<button class=\"sy-btn-group\">\n<td class=\"sy-ta-cell-{{ name }}\">\n"))->toBe([
            'css.md: names `sy-btn`, which no shipped template, PHP, TypeScript or stylesheet file writes',
            'css.md: names `sy-bttn`, which no shipped template, PHP, TypeScript or stylesheet file writes',
        ])
        ->and(CustomizationReference::keyMismatches('translations.md', $translations, ['sylament-tables' => ['table.empty.heading']]))->toBe([
            'translations.md#texts-of-the-tables-package: lists `table.empty.headng`, which the sylament-tables domain lacks',
        ])
        ->and(static fn(): array => CustomizationReference::identifierMismatches('javascript.md', "| Identifier | Where it runs |\n| --- | --- |\n| sylament--support--modal | Each modal |\n", []))->toThrow(LogicException::class, 'this row holds another: | sylament--support--modal | Each modal |');
});

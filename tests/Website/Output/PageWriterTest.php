<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\CompileError;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Output\PageWriter;
use Sylament\Website\Page\AlertConverter;
use Sylament\Website\Page\FieldFeatures;
use Sylament\Website\Page\LinkRewriter;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\PageParser;
use Sylament\Website\Page\UtilityName;
use Sylament\Website\Page\UtilitySet;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/page-writer/source';
    $this->out = WorkerDirectory::path() . '/website/page-writer/out';
    $this->filesystem = new Filesystem();
    $this->filesystem->remove([$this->sourceRoot, $this->out]);

    $this->writer = new PageWriter(sourceRoot: $this->sourceRoot, linkRewriter: new LinkRewriter(), alertConverter: new AlertConverter());
    $this->page = function (string $path, string $source): Page {
        $this->filesystem->dumpFile("{$this->sourceRoot}/{$path}.md", $source);

        return new PageParser()->parse($this->sourceRoot, "{$path}.md");
    };
    $this->written = fn(string $path): string => (string) file_get_contents("{$this->out}/content/docs/{$path}.md");
});

it('wraps a preview and its code in one example block, keeping its live root', function (): void {
    $page = ($this->page)('forms/text-input', "---\ntitle: Text input\ndescription: A page.\n---\n\nIntro.\n\n<Example name=\"forms/text-input/simple\" />\n\nOutro.\n");

    $this->writer->write($page, [8 => new RenderedExample(
        html: "<div data-controller=\"live sylament--forms--text-input\">\n\n    <input id=\"docs_forms_text-input_1.name\">\n</div>\n",
        framed: false,
        code: "TextInput::make('name')",
        language: 'php',
    )], $this->out, notificationsHost: '<div class="sy-no"></div>');

    expect(($this->written)('forms/text-input'))->toContain(<<<'MD'
        Intro.

        <div class="sy-docs-example">
        <div class="not-content sy-docs-preview" data-pagefind-ignore>
        <div data-controller="live sylament--forms--text-input">
            <input id="docs_forms_text-input_1.name">
        </div>
        </div>

        ```php
        TextInput::make('name')
        ```

        </div>

        Outro.
        MD);
});

it('writes an example without a preview as a bare code block', function (): void {
    $page = ($this->page)('styling/colors', "---\ntitle: Colors\ndescription: A page.\n---\n\nIntro.\n\n<Example name=\"styling/colors/panel\" no-preview />\n\nOutro.\n");

    $this->writer->write($page, [8 => new RenderedExample(
        html: null,
        framed: false,
        code: 'final class AdminPanelProvider {}',
        language: 'php',
    )], $this->out);

    expect(($this->written)('styling/colors'))->toContain(<<<'MD'
        Intro.

        ```php
        final class AdminPanelProvider {}
        ```

        Outro.
        MD)
        ->not->toContain('sy-docs-example')
        ->not->toContain('sy-docs-notifications');
});

it('ends a page with a live example with one notifications host outside the content styles', function (): void {
    $page = ($this->page)('actions/modals', "---\ntitle: Modals\ndescription: A page.\n---\n\n<Example name=\"actions/modals/a\" />\n\n<Example name=\"actions/modals/b\" />\n");
    $live = fn(string $id): RenderedExample => new RenderedExample(html: "<div id=\"{$id}\" data-controller=\"live\"></div>", framed: false, code: 'Action::make()', language: 'php');

    $this->writer->write($page, [6 => $live('a'), 8 => $live('b')], $this->out, notificationsHost: '<div class="sy-no" role="status"></div>');

    $written = ($this->written)('actions/modals');

    expect($written)->toEndWith("\n\n<div class=\"not-content sy-docs-notifications\" data-pagefind-ignore>\n<div class=\"sy-no\" role=\"status\"></div>\n</div>\n")
        ->and(mb_substr_count($written, 'role="status"'))->toBe(1);
});

it('gives a page with no live example no notifications host', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"forms/x/a\" />\n");

    $this->writer->write($page, [6 => new RenderedExample(html: '<span data-controller="sylament--support--section">x</span>', framed: false, code: 'X::make()', language: 'php')], $this->out, notificationsHost: '<div class="sy-no" role="status"></div>');

    expect(($this->written)('forms/x'))->not->toContain('role="status"')->not->toContain('sy-docs-notifications');
});

it('gives a page whose only live root sits in a frame no notifications host', function (): void {
    $page = ($this->page)('panels/pages', "---\ntitle: Pages\ndescription: A page.\n---\n\n<Example name=\"panels/pages/notes\" />\n");

    $this->writer->write($page, [6 => new RenderedExample(html: '<!DOCTYPE html><html><body data-controller="live"></body></html>', framed: true, code: 'final class Notes extends Page {}', language: 'php')], $this->out, notificationsHost: '<div class="sy-no" role="status"></div>');

    expect(($this->written)('panels/pages'))->not->toContain('role="status"');
});

it('refuses a live example when it is given no notifications host', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"forms/x/a\" />\n");

    expect(fn() => $this->writer->write($page, [6 => new RenderedExample(html: '<div data-controller="live"></div>', framed: false, code: 'X::make()', language: 'php')], $this->out))
        ->toThrow(LogicException::class, 'forms/x.md holds a live example but no notifications host was given');
});

it('frames a page', function (): void {
    $page = ($this->page)('panels/pages', "---\ntitle: Pages\ndescription: A page.\n---\n\n<Example name=\"panels/pages/settings\" />\n");
    $framed = new RenderedExample(html: '<!DOCTYPE html><html></html>', framed: true, code: 'final class Settings extends Page {}', language: 'php');

    $this->writer->write($page, [6 => $framed], $this->out);

    expect(($this->written)('panels/pages'))
        ->toContain("<div class=\"sy-docs-example\">\n<iframe class=\"sy-docs-frame\" src=\"/docs-frames/panels/pages/1.html\" title=\"Pages preview\" loading=\"lazy\"></iframe>\n\n```php\nfinal class Settings extends Page {}\n```\n\n</div>")
        ->not->toContain('<!DOCTYPE html>');
});

it("writes the edit URL of the source page, the URL of its Markdown copy for the title's link and the head, and the pre-1.0 notice as its banner", function (): void {
    $page = ($this->page)('forms/text-input', "---\ntitle: 'Text input: basics'\ndescription: A single-line field.\n---\n\nBody.\n");

    $this->writer->write($page, [], $this->out);

    preg_match('/\A---\n(.*?)\n---\n/s', ($this->written)('forms/text-input'), $frontMatter);

    expect(Yaml::parse($frontMatter[1] ?? ''))->toBe([
        'title' => 'Text input: basics',
        'description' => 'A single-line field.',
        'editUrl' => 'https://github.com/sylament/sylament/edit/main/docs/public/forms/text-input.md',
        'markdownUrl' => '/docs/forms/text-input.md',
        'banner' => ['content' => PageWriter::PRE_RELEASE_NOTICE],
        'head' => [
            ['tag' => 'link', 'attrs' => ['rel' => 'alternate', 'type' => 'text/markdown', 'href' => '/docs/forms/text-input.md']],
            ['tag' => 'link', 'attrs' => ['rel' => 'describedby', 'type' => 'text/plain', 'href' => '/llms.txt']],
        ],
    ]);
});

it('fences code holding backticks with a longer fence', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"forms/x/fence\" />\n");

    $this->writer->write($page, [6 => new RenderedExample(html: '<span>x</span>', framed: false, code: "{# ``` #}\n<span>x</span>", language: 'twig')], $this->out);

    expect(($this->written)('forms/x'))->toContain("````twig\n{# ``` #}\n<span>x</span>\n````");
});

it('converts an alert after placing the examples', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\n> [!TIP]\n> Read on.\n\n<Example name=\"forms/x/simple\" />\n");

    $this->writer->write($page, [9 => new RenderedExample(html: '<span>x</span>', framed: false, code: 'X::make()', language: 'php')], $this->out);

    expect(($this->written)('forms/x'))
        ->toContain(":::tip\nRead on.\n:::")
        ->toContain("<div class=\"sy-docs-example\">\n<div class=\"not-content sy-docs-preview\" data-pagefind-ignore>\n<span>x</span>\n</div>");
});

it('rewrites a link to a page that exists', function (): void {
    ($this->page)('tables/index', "---\ntitle: Tables\ndescription: A page.\n---\n");
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\nSee [the `tables` index](../tables/index.md#top), not `[code](nowhere.md)`.\n\n[ref]: ../tables/index.md\n[^note]: A footnote, not a link.\n");

    $this->writer->write($page, [], $this->out);

    expect(($this->written)('forms/x'))
        ->toContain('See [the `tables` index](/docs/tables/#top), not `[code](nowhere.md)`.')
        ->toContain('[ref]: /docs/tables/')
        ->toContain('[^note]: A footnote, not a link.');
});

it('fails naming the line of a link to a missing page', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\nIntro.\n\nSee [select](select.md).\n");

    expect(fn() => $this->writer->write($page, [], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:8: the link select.md targets forms/select.md, which does not exist');
});

it('fails naming the second example for an id already on the page', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"forms/x/a\" />\n\n<Example name=\"forms/x/b\" />\n");
    $inline = fn(string $html): RenderedExample => new RenderedExample(html: $html, framed: false, code: 'X::make()', language: 'php');

    expect(fn() => $this->writer->write($page, [6 => $inline('<input id="tableFiltersForm.shelf">'), 8 => $inline('<div><input id="tableFiltersForm.shelf"></div>')], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:8: the id "tableFiltersForm.shelf" is already on the page');
});

it('refuses a tag inside a list', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\n- <Example name=\"forms/x/a\" />\n");

    expect(fn() => $this->writer->write($page, [6 => new RenderedExample(html: '<span>x</span>', framed: false, code: 'X::make()', language: 'php')], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> must start its line, outside any list or quote');
});

it('refuses a hand-written aside naming its line', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\nIntro.\n\n:::note\nHello.\n:::\n");

    expect(fn() => $this->writer->write($page, [], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:8: write a callout as a GitHub alert (> [!NOTE]), never as :::');
});

it('refuses a marker that is no GitHub alert naming its line', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\nIntro.\n\n> [!INFO]\n> Hello.\n");

    expect(fn() => $this->writer->write($page, [], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:8: [!INFO] is no GitHub alert type');
});

it('lets a ::: line stand inside a code fence', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\n```md\n:::note\n:::\n```\n");

    $this->writer->write($page, [], $this->out);

    expect(($this->written)('forms/x'))->toContain(":::note\n:::");
});

it('writes the feature tags of a field page as site URLs', function (): void {
    ($this->page)('forms/fields', "---\ntitle: Field features\ndescription: A page.\n---\n");
    ($this->page)('forms/validation', "---\ntitle: Validation\ndescription: A page.\n---\n");
    $page = ($this->page)('forms/select', "---\ntitle: Select\ndescription: A page.\ncomponent: Sylament\\Forms\\Components\\Select\n---\n\nBody.\n");

    $this->writer->write($page, [], $this->out);

    preg_match('/\A---\n(.*?)\n---\n/s', ($this->written)('forms/select'), $frontMatter);

    expect(Yaml::parse($frontMatter[1] ?? '')['featureTags'] ?? null)->toBe(array_map(static fn(array $row): array => [
        'label' => $row['label'],
        'links' => array_map(static function (array $tag): array {
            [$path, $anchor] = explode('#', $tag['target'], 2);

            return ['label' => $tag['label'], 'href' => '/docs/' . mb_substr($path, 0, -3) . '/#' . $anchor];
        }, $row['tags']),
    ], FieldFeatures::rows(Select::class)));
});

it('writes no feature tags for a page that names no component', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\nBody.\n");

    $this->writer->write($page, [], $this->out);

    preg_match('/\A---\n(.*?)\n---\n/s', ($this->written)('forms/x'), $frontMatter);

    expect(Yaml::parse($frontMatter[1] ?? ''))->not->toHaveKey('featureTags');
});

it('fails when the page a feature tag links does not exist', function (): void {
    ($this->page)('forms/fields', "---\ntitle: Field features\ndescription: A page.\n---\n");
    $page = ($this->page)('forms/select', "---\ntitle: Select\ndescription: A page.\ncomponent: Sylament\\Forms\\Components\\Select\n---\n\nBody.\n");

    expect(fn() => $this->writer->write($page, [], $this->out))
        ->toThrow(CompileError::class, 'forms/select.md:1: the link validation.md#common-constraints targets forms/validation.md, which does not exist');
});

it('writes a UtilityInjection tag as its collapsed table, beside the examples keyed by their own lines', function (): void {
    $page = ($this->page)('forms/select', "---\ntitle: Select\ndescription: A page.\n---\n\nIntro.\n\n<Example name=\"forms/select/simple\" no-preview />\n\n<UtilityInjection set=\"field\" />\n\nOutro.\n");

    $this->writer->write($page, [
        8 => new RenderedExample(html: null, framed: false, code: "Select::make('author')", language: 'php'),
        10 => new UtilitySet('Names a closure can take', [new UtilityName('state', 'mixed|null', 'The state.')]),
    ], $this->out);

    expect(($this->written)('forms/select'))->toContain(<<<'MD'
        ```php
        Select::make('author')
        ```

        <details class="sy-docs-utility-injection">
        <summary>Names a closure can take</summary>
        <table>
        <thead>
        <tr><th>Name</th><th>Type</th><th>Description</th></tr>
        </thead>
        <tbody>
        <tr><td><code>$state</code></td><td><code>mixed|null</code></td><td>The state.</td></tr>
        </tbody>
        </table>
        </details>

        Outro.
        MD);
});

it('refuses a UtilityInjection tag that was given no rendering', function (): void {
    $page = ($this->page)('forms/select', "---\ntitle: Select\ndescription: A page.\n---\n\n<UtilityInjection set=\"field\" />\n");

    expect(fn() => $this->writer->write($page, [], $this->out))->toThrow(LogicException::class, 'Nothing was rendered for the <UtilityInjection> tag at forms/select.md:6.');
});

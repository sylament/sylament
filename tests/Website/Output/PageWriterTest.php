<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\CompileError;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Output\PageWriter;
use Sylament\Website\Page\AlertConverter;
use Sylament\Website\Page\LinkRewriter;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\PageParser;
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
    $this->written = fn (string $path): string => (string) file_get_contents("{$this->out}/content/docs/{$path}.md");
});

it('wraps a preview and its code in one example block', function (): void {
    $page = ($this->page)('forms/text-input', "---\ntitle: Text input\n---\n\nIntro.\n\n<Example name=\"forms/text-input/simple\" />\n\nOutro.\n");

    $this->writer->write($page, [7 => new RenderedExample(
        html: "<div data-controller=\"live sylament--forms--text-input\">\n\n    <input id=\"docs_forms_text-input_1.name\">\n</div>\n",
        framed: false,
        code: "TextInput::make('name')",
        language: 'php',
    )], $this->out);

    expect(($this->written)('forms/text-input'))->toContain(<<<'MD'
        Intro.

        <div class="sy-docs-example">
        <div class="not-content sy-docs-preview" data-pagefind-ignore>
        <div data-controller="sylament--forms--text-input">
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

it('frames an opened action and a page', function (): void {
    $page = ($this->page)('actions/modal', "---\ntitle: Modal\n---\n\n<Example name=\"actions/modal/compose\" open />\n\n<Example name=\"actions/modal/settings\" />\n");
    $framed = fn (string $code): RenderedExample => new RenderedExample(html: '<!DOCTYPE html><html></html>', framed: true, code: $code, language: 'php');

    $this->writer->write($page, [5 => $framed("Action::make('compose')"), 7 => $framed('final class Settings extends Page {}')], $this->out);

    expect(($this->written)('actions/modal'))
        ->toContain("<div class=\"sy-docs-example\">\n<iframe class=\"sy-docs-frame\" src=\"/docs-frames/actions/modal/1.html\" title=\"Modal preview\" loading=\"lazy\"></iframe>\n\n```php\nAction::make('compose')\n```\n\n</div>")
        ->toContain('<iframe class="sy-docs-frame" src="/docs-frames/actions/modal/2.html" title="Modal preview" loading="lazy"></iframe>')
        ->not->toContain('<!DOCTYPE html>');
});

it('writes the edit URL of the source page', function (): void {
    $page = ($this->page)('forms/text-input', "---\ntitle: 'Text input: basics'\ndescription: A single-line field.\n---\n\nBody.\n");

    $this->writer->write($page, [], $this->out);

    preg_match('/\A---\n(.*?)\n---\n/s', ($this->written)('forms/text-input'), $frontMatter);

    expect(Yaml::parse($frontMatter[1] ?? ''))->toBe([
        'title' => 'Text input: basics',
        'description' => 'A single-line field.',
        'editUrl' => 'https://github.com/sylament/sylament/edit/main/docs/public/forms/text-input.md',
    ]);
});

it('fences code holding backticks with a longer fence', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\n---\n\n<Example name=\"forms/x/fence\" />\n");

    $this->writer->write($page, [5 => new RenderedExample(html: '<span>x</span>', framed: false, code: "{# ``` #}\n<span>x</span>", language: 'twig')], $this->out);

    expect(($this->written)('forms/x'))->toContain("````twig\n{# ``` #}\n<span>x</span>\n````");
});

it('converts an alert after placing the examples', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\n---\n\n> [!TIP]\n> Read on.\n\n<Example name=\"forms/x/simple\" />\n");

    $this->writer->write($page, [8 => new RenderedExample(html: '<span>x</span>', framed: false, code: 'X::make()', language: 'php')], $this->out);

    expect(($this->written)('forms/x'))
        ->toContain(":::tip\nRead on.\n:::")
        ->toContain("<div class=\"sy-docs-example\">\n<div class=\"not-content sy-docs-preview\" data-pagefind-ignore>\n<span>x</span>\n</div>");
});

it('rewrites a link to a page that exists', function (): void {
    ($this->page)('tables/index', "---\ntitle: Tables\n---\n");
    $page = ($this->page)('forms/x', "---\ntitle: X\n---\n\nSee [the `tables` index](../tables/index.md#top), not `[code](nowhere.md)`.\n\n[ref]: ../tables/index.md\n[^note]: A footnote, not a link.\n");

    $this->writer->write($page, [], $this->out);

    expect(($this->written)('forms/x'))
        ->toContain('See [the `tables` index](/docs/tables/#top), not `[code](nowhere.md)`.')
        ->toContain('[ref]: /docs/tables/')
        ->toContain('[^note]: A footnote, not a link.');
});

it('fails naming the line of a link to a missing page', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\n---\n\nIntro.\n\nSee [select](select.md).\n");

    expect(fn () => $this->writer->write($page, [], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:7: the link select.md targets forms/select.md, which does not exist');
});

it('fails naming the second example for an id already on the page', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\n---\n\n<Example name=\"forms/x/a\" />\n\n<Example name=\"forms/x/b\" />\n");
    $inline = fn (string $html): RenderedExample => new RenderedExample(html: $html, framed: false, code: 'X::make()', language: 'php');

    expect(fn () => $this->writer->write($page, [5 => $inline('<input id="tableFiltersForm.shelf">'), 7 => $inline('<div><input id="tableFiltersForm.shelf"></div>')], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:7: the id "tableFiltersForm.shelf" is already on the page');
});

it('refuses a tag inside a list', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\n---\n\n- <Example name=\"forms/x/a\" />\n");

    expect(fn () => $this->writer->write($page, [5 => new RenderedExample(html: '<span>x</span>', framed: false, code: 'X::make()', language: 'php')], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:5: <Example> must start its line, outside any list or quote');
});

it('refuses a hand-written aside naming its line', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\n---\n\nIntro.\n\n:::note\nHello.\n:::\n");

    expect(fn () => $this->writer->write($page, [], $this->out))
        ->toThrow(CompileError::class, 'forms/x.md:7: write a callout as a GitHub alert (> [!NOTE]), never as :::');
});

it('lets a ::: line stand inside a code fence', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\n---\n\n```md\n:::note\n:::\n```\n");

    $this->writer->write($page, [], $this->out);

    expect(($this->written)('forms/x'))->toContain(":::note\n:::");
});

<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Output\LlmsWriter;
use Sylament\Website\Output\PageWriter;
use Sylament\Website\Page\FieldFeatures;
use Sylament\Website\Page\LinkRewriter;
use Sylament\Website\Page\Navigation;
use Sylament\Website\Page\NavigationGroup;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\PageParser;
use Sylament\Website\Page\UtilityName;
use Sylament\Website\Page\UtilitySet;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/llms-writer/source';
    $this->out = WorkerDirectory::path() . '/website/llms-writer/out';
    $this->filesystem = new Filesystem();
    $this->filesystem->remove([$this->sourceRoot, $this->out]);

    $this->writer = new LlmsWriter(new LinkRewriter());
    $this->page = function (string $path, string $source): Page {
        $this->filesystem->dumpFile("{$this->sourceRoot}/{$path}.md", $source);

        return new PageParser()->parse($this->sourceRoot, "{$path}.md");
    };
    $this->written = fn(string $path): string => (string) file_get_contents("{$this->out}/public/{$path}");
});

it("writes a field page's feature tags as a line of absolute links per row, between the description and the body", function (): void {
    $page = ($this->page)('forms/textarea', "---\ntitle: Textarea\ndescription: A multi-line field.\ncomponent: Sylament\\Forms\\Components\\Textarea\n---\n\nBody.\n");

    $this->writer->writePage($page, [], $this->out);

    $lines = array_map(static fn(array $row): string => $row['label'] . ': ' . implode(', ', array_map(
        static fn(array $tag): string => "[{$tag['label']}](https://sylament.com/docs/{$tag['target']})",
        $row['tags'],
    )) . "\n\n", FieldFeatures::rows(Textarea::class));

    expect(($this->written)('docs/forms/textarea.md'))->toBe("# Textarea\n\nA multi-line field.\n\n> " . PageWriter::PRE_RELEASE_NOTICE . "\n\n" . implode('', $lines) . "Body.\n");
});

it('writes no feature tags for a page that names no component', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\nBody.\n");

    $this->writer->writePage($page, [], $this->out);

    expect(($this->written)('docs/forms/x.md'))->toBe("# X\n\nA page.\n\n> " . PageWriter::PRE_RELEASE_NOTICE . "\n\nBody.\n");
});

it("links another page by the absolute URL of its Markdown copy, and leaves an example's code and any other link as written", function (): void {
    $page = ($this->page)('forms/select', "---\ntitle: Select\ndescription: A page.\n---\n\n"
        . "See [Field features](fields.md#adding-a-placeholder), [Forms](index.md), [Layout](../schemas/layout.md), [its options](#options) and [Symfony](https://symfony.com/doc).\n\n"
        . "<Example name=\"forms/select/simple\" />\n");

    $this->writer->writePage($page, [8 => new RenderedExample(html: '<select></select>', framed: false, code: '// [a link](fields.md) in code', language: 'php')], $this->out);

    expect(($this->written)('docs/forms/select.md'))->toBe("# Select\n\nA page.\n\n> " . PageWriter::PRE_RELEASE_NOTICE . "\n\n"
        . 'See [Field features](https://sylament.com/docs/forms/fields.md#adding-a-placeholder), [Forms](https://sylament.com/docs/forms/index.md), '
        . "[Layout](https://sylament.com/docs/schemas/layout.md), [its options](#options) and [Symfony](https://symfony.com/doc).\n\n"
        . "```php\n// [a link](fields.md) in code\n```\n");
});

it('lists every page in the index by the absolute URL of its Markdown copy, and says how any page is served as Markdown', function (): void {
    $introduction = ($this->page)('index', "---\ntitle: Introduction\ndescription: The docs.\n---\n\nBody.\n");
    $forms = ($this->page)('forms/index', "---\ntitle: Forms\ndescription: The fields.\n---\n\nBody.\n");

    $this->writer->writeIndex(new Navigation([$introduction, new NavigationGroup('Forms', [$forms])]), $this->out);

    expect(($this->written)('llms.txt'))
        ->toStartWith("# Sylament\n\n> Sylament is ")
        ->toContain(PageWriter::PRE_RELEASE_NOTICE)
        ->toContain('`Accept: text/markdown`')
        ->toContain('with `.md` in place of its trailing slash')
        ->toEndWith("\n## Docs\n\n- [Introduction](https://sylament.com/docs/index.md): The docs.\n\n## Forms\n\n- [Forms](https://sylament.com/docs/forms/index.md): The fields.\n");
});

it("lists a subgroup as an item of its group holding its pages one level in, so a page after it stays the group's", function (): void {
    $forms = ($this->page)('forms/index', "---\ntitle: Forms\ndescription: The fields.\n---\n\nBody.\n");
    $select = ($this->page)('forms/select', "---\ntitle: Select\ndescription: A choice.\n---\n\nBody.\n");
    $testing = ($this->page)('forms/testing', "---\ntitle: Testing forms\ndescription: The helpers.\n---\n\nBody.\n");

    $this->writer->writeIndex(new Navigation([new NavigationGroup('Forms', [$forms, new NavigationGroup('Fields', [$select]), $testing])]), $this->out);

    expect(($this->written)('llms.txt'))->toEndWith("\n## Forms\n\n"
        . "- [Forms](https://sylament.com/docs/forms/index.md): The fields.\n"
        . "- Fields\n"
        . "  - [Select](https://sylament.com/docs/forms/select.md): A choice.\n"
        . "- [Testing forms](https://sylament.com/docs/forms/testing.md): The helpers.\n");
});

it('writes a UtilityInjection tag as a plain table, a union type in one cell, beside the examples keyed by their own lines', function (): void {
    $page = ($this->page)('forms/select', "---\ntitle: Select\ndescription: A page.\n---\n\nIntro.\n\n<Example name=\"forms/select/simple\" no-preview />\n\n<UtilityInjection set=\"field\" />\n\nOutro.\n");

    $this->writer->writePage($page, [
        8 => new RenderedExample(html: null, framed: false, code: "Select::make('author')", language: 'php'),
        10 => new UtilitySet('Names a closure can take', [new UtilityName('record', '?string|null', 'The record.')]),
    ], $this->out);

    expect(($this->written)('docs/forms/select.md'))->toContain(<<<'MD'
        ```php
        Select::make('author')
        ```

        Names a closure can take:

        | Name | Type | Description |
        | --- | --- | --- |
        | `$record` | `?string\|null` | The record. |

        Outro.
        MD);
});

it('refuses a UtilityInjection tag that was given no rendering', function (): void {
    $page = ($this->page)('forms/select', "---\ntitle: Select\ndescription: A page.\n---\n\n<UtilityInjection set=\"field\" />\n");

    expect(fn() => $this->writer->writePage($page, [], $this->out))->toThrow(LogicException::class, 'Nothing was rendered for the <UtilityInjection> tag at forms/select.md:6.');
});

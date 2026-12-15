<?php

declare(strict_types=1);

use Sylament\Forms\Components\Field;
use Sylament\Forms\Components\Select;
use Sylament\Schemas\Components\Section;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\CompileError;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\PageParser;
use Sylament\Website\Page\Tag;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/page-parser';
    $this->filesystem = new Filesystem();
    $this->filesystem->remove($this->sourceRoot);
});

it('reads the title and description from frontmatter', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/text-input.md', "---\ntitle: Text input\ndescription: A single-line field.\n---\n\nBody.\n");

    $page = new PageParser()->parse($this->sourceRoot, 'forms/text-input.md');

    expect($page->path)->toBe('forms/text-input')
        ->and($page->title)->toBe('Text input')
        ->and($page->description)->toBe('A single-line field.')
        ->and($page->markdown)->toBe("Body.\n")
        ->and($page->tags)->toBe([]);
});

it('refuses a missing page file with a LogicException and no PHP warning', function (): void {
    $this->filesystem->mkdir($this->sourceRoot);
    $warnings = [];
    set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
        $warnings[] = $message;

        return true;
    });

    try {
        expect(fn(): Page => new PageParser()->parse($this->sourceRoot, 'forms/missing.md'))
            ->toThrow(LogicException::class, 'Could not read ' . $this->sourceRoot . '/forms/missing.md.');
    } finally {
        restore_error_handler();
    }

    expect($warnings)->toBe([]);
});

it('collects an Example tag with its attributes and line', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/text-input.md', "---\ntitle: Text input\ndescription: A page.\n---\n\nIntro.\n\n<Example name=\"forms/text-input/simple\" />\n\nOutro.\n");

    $page = new PageParser()->parse($this->sourceRoot, 'forms/text-input.md');

    expect($page->tags)->toEqual([new Tag('Example', ['name' => 'forms/text-input/simple'], 8)]);
});

it('refuses an unknown tag naming its line', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Exampel name=\"x\" />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: unknown tag <Exampel>');
});

it('refuses an Example without a name', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> needs a non-empty name');
});

it('refuses a tag that does not stand alone between blank lines', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\nIntro.\n<Example name=\"forms/x/simple\" />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:7: <Example> must stand alone, with a blank line before and after it');
});

it('refuses a tag in a table cell naming the table line', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n| Option | Type |\n| --- | --- |\n| items | <Example name=\"x\" /> |\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> must stand alone, with a blank line before and after it');
});

it('refuses a page without a title', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ndescription: No title.\n---\n\nBody.\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:1: the frontmatter needs a non-empty title');
});

it('leaves tags and Twig inside a code fence alone', function (): void {
    $fence = "```twig\n<Example name=\"nope\" />\n{% if x %}\n<twig:SylamentSupport:Button />\n{% endif %}\n```\n";
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n" . $fence);

    $page = new PageParser()->parse($this->sourceRoot, 'forms/x.md');

    expect($page->tags)->toBe([])
        ->and($page->markdown)->toBe($fence);
});

it('refuses a tag inside an HTML block naming its line', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<div>\n<Example name=\"forms/x/simple\" />\n</div>\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:7: <Example> must stand alone, with a blank line before and after it');
});

it('refuses a tag written in lowercase', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<example name=\"forms/x/simple\" />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> must stand alone, with a blank line before and after it');
});

it('refuses a lone closing tag', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\nIntro.\n\n</Example>\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:8: <Example> must stand alone, with a blank line before and after it');
});

it('suggests backticks for a prose generic, which reads as a tag', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\nA Collection<User> holds users.\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <User> must stand alone, with a blank line before and after it; write it in backticks when it is prose');
});

it('counts the lines of a multi-line code span and inline HTML before a tag', function (string $before): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n{$before}\nthen <Example name=\"x\" /> here\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:9: <Example> must stand alone');
})->with([
    'a code span' => ["a `one\ntwo\nthree` b"],
    'an inline HTML element' => ["a <span\nclass=\"q\"\n>b</span> c"],
]);

it('refuses a closing tag inside a paragraph', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\nIntro </Example> text.\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> must stand alone, with a blank line before and after it');
});

it('accepts a tag on its own between blank lines after a details element', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<details>\n<summary>More</summary>\n\n<Example name=\"forms/x/simple\" />\n\n</details>\n");

    expect(new PageParser()->parse($this->sourceRoot, 'forms/x.md')->tags)->toHaveCount(1);
});

it('refuses an attribute the tag does not have', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"x\" foo=\"1\" />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> has no attribute foo');
});

it('refuses a repeated attribute', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a\" name=\"b\" />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> repeats the attribute name');
});

it('refuses a tag that is not one self-closing tag', function (string $tag): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n{$tag}\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> must be one self-closing tag on its own line');
})->with([
    'an open tag' => ['<Example name="a/b/c">'],
    'an unquoted value' => ['<Example name=a />'],
]);

it('refuses a no-preview attribute that carries a value', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" no-preview=\"x\" />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, "forms/x.md:6: <Example>'s no-preview takes no value");
});

it('collects the bare submit attribute of an Example', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" submit />\n");

    $page = new PageParser()->parse($this->sourceRoot, 'forms/x.md');

    expect($page->tags)->toEqual([new Tag('Example', ['name' => 'a/b/c', 'submit' => true], 6)]);
});

it('collects the bare no-preview attribute of an Example', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" no-preview />\n");

    $page = new PageParser()->parse($this->sourceRoot, 'forms/x.md');

    expect($page->tags)->toEqual([new Tag('Example', ['name' => 'a/b/c', 'no-preview' => true], 6)]);
});

it('refuses an Example with both submit and no-preview', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" submit no-preview />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> takes submit or no-preview, never both');
});

it('collects the record attribute of an Example as its value', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" record=\"Post\" />\n");

    $page = new PageParser()->parse($this->sourceRoot, 'forms/x.md');

    expect($page->tags)->toEqual([new Tag('Example', ['name' => 'a/b/c', 'record' => 'Post'], 6)]);
});

it('refuses an Example with both record and no-preview', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" record=\"Post\" no-preview />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> takes record or no-preview, never both');
});

it('refuses an Example with a relationship beside no-preview or record', function (string $attributes, string $message): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" {$attributes} />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, "forms/x.md:6: {$message}");
})->with([
    'no-preview, which never runs it' => ['relationship="Post.tags" no-preview', '<Example> takes relationship or no-preview, never both'],
    "record, whose query would replace the relationship's" => ['record="Post" relationship="Post.tags"', '<Example> takes record or relationship, never both'],
]);

it('refuses an Example with both page and no-preview, which leaves nothing to frame', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" page=\"edit\" no-preview />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> takes page or no-preview, never both');
});

it('refuses a bare record attribute', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" record />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: <Example> needs a non-empty record');
});

it('refuses a submit attribute that carries a value', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n<Example name=\"a/b/c\" submit=\"x\" />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, "forms/x.md:6: <Example>'s submit takes no value");
});

it('refuses a page without a description', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\n---\n\nBody.\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:1: the frontmatter needs a non-empty description');
});

it('refuses frontmatter that is not valid YAML', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: [X\ndescription: A page.\n---\n\nBody.\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:1: the frontmatter is not valid YAML');
});

it('refuses a title or description that is no string', function (string $frontMatter, string $message): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\n{$frontMatter}\n---\n\nBody.\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:1: ' . $message);
})->with([
    'a numeric description' => ["title: X\ndescription: 42", 'the frontmatter needs a non-empty description'],
    'a list description' => ["title: X\ndescription: [a, b]", 'the frontmatter needs a non-empty description'],
    'a numeric title' => ["title: 7\ndescription: A page.", 'the frontmatter needs a non-empty title'],
]);

it('refuses a description of more than one line', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: |\n  One line.\n  Another.\n---\n\nBody.\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:1: the frontmatter needs a one-line description');
});

it('reads the form field a page names in its component key', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/select.md', "---\ntitle: Select\ndescription: A page.\ncomponent: Sylament\\Forms\\Components\\Select\n---\n\nBody.\n");

    expect(new PageParser()->parse($this->sourceRoot, 'forms/select.md')->component)->toBe(Select::class);
});

it('reads no component from a page without the key', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\nBody.\n");

    expect(new PageParser()->parse($this->sourceRoot, 'forms/x.md')->component)->toBeNull();
});

it('refuses a component that is no form field', function (string $component, string $message): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\ncomponent: {$component}\n---\n\nBody.\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:1: ' . $message);
})->with([
    'an empty value' => ['', "the frontmatter's component needs a class name"],
    'a list' => ['[Select]', "the frontmatter's component needs a class name"],
    'no class' => ['Sylament\Forms\Components\Selectt', "the frontmatter's component Sylament\\Forms\\Components\\Selectt is no class"],
    'a component that is no field' => [Section::class, "the frontmatter's component Sylament\\Schemas\\Components\\Section is no subclass of Sylament\\Forms\\Components\\Field"],
    'the field base class' => [Field::class, "the frontmatter's component Sylament\\Forms\\Components\\Field is no subclass of Sylament\\Forms\\Components\\Field"],
]);

it('collects a UtilityInjection tag with its set and extras', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/select.md', "---\ntitle: Select\ndescription: A page.\n---\n\nIntro.\n\n<UtilityInjection set=\"field\" extras=\"Select::getSearchResultsUsing\" />\n\nOutro.\n");

    expect(new PageParser()->parse($this->sourceRoot, 'forms/select.md')->tags)->toEqual([
        new Tag('UtilityInjection', ['set' => 'field', 'extras' => 'Select::getSearchResultsUsing'], 8),
    ]);
});

it('refuses a UtilityInjection tag that names no set, an empty extras or an unknown attribute', function (string $tag, string $message): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\n{$tag}\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:6: ' . $message);
})->with([
    'no set' => ['<UtilityInjection />', '<UtilityInjection> needs a non-empty set'],
    'an empty set' => ['<UtilityInjection set="" />', '<UtilityInjection> needs a non-empty set'],
    'an empty extras' => ['<UtilityInjection set="field" extras="" />', '<UtilityInjection> needs a non-empty extras'],
    'a name attribute' => ['<UtilityInjection set="field" name="x" />', '<UtilityInjection> has no attribute name'],
]);

it('refuses a UtilityInjection tag that does not stand alone', function (): void {
    $this->filesystem->dumpFile($this->sourceRoot . '/forms/x.md', "---\ntitle: X\ndescription: A page.\n---\n\nIntro.\n<UtilityInjection set=\"field\" />\n");

    expect(fn(): mixed => new PageParser()->parse($this->sourceRoot, 'forms/x.md'))
        ->toThrow(CompileError::class, 'forms/x.md:7: <UtilityInjection> must stand alone, with a blank line before and after it');
});

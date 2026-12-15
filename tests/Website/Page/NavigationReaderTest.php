<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\CompileError;
use Sylament\Website\Page\NavigationGroup;
use Sylament\Website\Page\NavigationReader;
use Sylament\Website\Page\Page;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/navigation-reader';
    new Filesystem()->remove($this->sourceRoot);

    $this->pages = array_map(
        static fn(string $path): Page => new Page(path: $path, title: ucfirst($path), description: 'A page.', markdown: '', tags: [], bodyLine: 1),
        ['index', 'forms/text-input', 'forms/textarea', 'tables/columns'],
    );
    $this->read = function (string $yaml, ?array $pages = null): mixed {
        new Filesystem()->dumpFile($this->sourceRoot . '/navigation.yaml', $yaml);

        return new NavigationReader()->read($this->sourceRoot, $pages ?? $this->pages);
    };
});

it('reads pages and groups in the listed order', function (): void {
    $navigation = ($this->read)("- index\n- label: Tables\n  pages:\n    - tables/columns\n- label: Forms\n  pages:\n    - forms/textarea\n    - forms/text-input\n");

    expect($navigation->entries)->toHaveCount(3)
        ->and($navigation->entries[0])->toBe($this->pages[0])
        ->and($navigation->entries[1])->toBeInstanceOf(NavigationGroup::class)
        ->and($navigation->entries[1]->label)->toBe('Tables')
        ->and($navigation->entries[1]->pages)->toBe([$this->pages[3]])
        ->and($navigation->entries[2]->pages)->toBe([$this->pages[2], $this->pages[1]]);
});

it('reads a subgroup inside a group, in the listed order', function (): void {
    $navigation = ($this->read)("- index\n- label: Forms\n  pages:\n    - label: Fields\n      pages:\n        - forms/textarea\n    - forms/text-input\n- label: Tables\n  pages:\n    - tables/columns\n");

    expect($navigation->entries[1]->pages)->toHaveCount(2)
        ->and($navigation->entries[1]->pages[0])->toBeInstanceOf(NavigationGroup::class)
        ->and($navigation->entries[1]->pages[0]->label)->toBe('Fields')
        ->and($navigation->entries[1]->pages[0]->pages)->toBe([$this->pages[2]])
        ->and($navigation->entries[1]->pages[1])->toBe($this->pages[1]);
});

it('fails for a group inside a subgroup', function (): void {
    expect(fn(): mixed => ($this->read)("- index\n- label: Forms\n  pages:\n    - forms/text-input\n    - label: Fields\n      pages:\n        - label: Long\n          pages:\n            - forms/textarea\n- label: Tables\n  pages:\n    - tables/columns\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:7: the group [Long] sits in a subgroup, which holds pages only');
});

it('fails for a page file the list lacks', function (): void {
    expect(fn(): mixed => ($this->read)("- index\n- forms/text-input\n- tables/columns\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:1: the page [forms/textarea] is not listed');
});

it('fails for a listed page with no file', function (): void {
    expect(fn(): mixed => ($this->read)("- index\n- forms/text-input\n- forms/textarea\n- tables/columns\n- tables/rows\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:5: the page [tables/rows] is listed but has no file');
});

it('fails for a page listed twice', function (): void {
    expect(fn(): mixed => ($this->read)("- index\n- forms/text-input\n- forms/textarea\n- tables/columns\n- label: Again\n  pages:\n    - forms/textarea\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:7: the page [forms/textarea] is listed twice');
});

it('fails for two groups with one label', function (): void {
    expect(fn(): mixed => ($this->read)("- index\n- label: Forms\n  pages:\n    - forms/text-input\n    - forms/textarea\n- label: 'Forms'\n  pages:\n    - tables/columns\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:6: the label [Forms] is on two groups');
});

it('lets a subgroup share the label of a group elsewhere', function (): void {
    $navigation = ($this->read)("- index\n- label: Forms\n  pages:\n    - label: Tables\n      pages:\n        - forms/textarea\n    - forms/text-input\n- label: Tables\n  pages:\n    - tables/columns\n");

    expect($navigation->entries)->toHaveCount(3);
});

it('fails for the docs home inside a group', function (): void {
    expect(fn(): mixed => ($this->read)("- label: Forms\n  pages:\n    - forms/text-input\n    - forms/textarea\n    - index\n- label: Tables\n  pages:\n    - tables/columns\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:5: the page [index] is the docs home and cannot sit in a group');
});

it('fails for a page listed after a group', function (): void {
    expect(fn(): mixed => ($this->read)("- label: Forms\n  pages:\n    - forms/text-input\n    - forms/textarea\n- index\n- label: Tables\n  pages:\n    - tables/columns\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:5: the page [index] must be listed before the first group');
});

it('fails for a group without pages', function (): void {
    expect(fn(): mixed => ($this->read)("- index\n- label: Forms\n  pages: []\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:2: the group [Forms] needs a non-empty list of pages');
});

it('fails for an entry that is neither a page path nor a label with pages', function (): void {
    expect(fn(): mixed => ($this->read)("- index\n- 42\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:2: an entry must be a page path or a map with a label and pages');
    expect(fn(): mixed => ($this->read)("- index\n- label: Forms\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:1: an entry must be a page path or a map with a label and pages');
});

it('fails for a file that is not valid YAML or not a list', function (): void {
    expect(fn(): mixed => ($this->read)("- [index\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:2: not valid YAML');

    try {
        ($this->read)("- index\n- label: Forms\n\tpages: []\n");
        $this->fail('The tab was not rejected.');
    } catch (CompileError $compileError) {
        expect($compileError->getMessage())->toStartWith('navigation.yaml:3: not valid YAML')
            ->and($compileError->getMessage())->not->toContain($this->sourceRoot);
    }
    expect(fn(): mixed => ($this->read)("index\n"))
        ->toThrow(CompileError::class, 'navigation.yaml:1: the file must be a list');
    expect(fn(): mixed => ($this->read)(''))
        ->toThrow(CompileError::class, 'navigation.yaml:1: the file must be a list');
});

it('fails when the file is missing', function (): void {
    new Filesystem()->mkdir($this->sourceRoot);

    expect(fn(): mixed => new NavigationReader()->read($this->sourceRoot, $this->pages))
        ->toThrow(CompileError::class, 'navigation.yaml:1: the file is missing');
});

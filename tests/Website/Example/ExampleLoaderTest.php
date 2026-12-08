<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\CompileError;
use Sylament\Website\Example\ExampleKind;
use Sylament\Website\Example\ExampleLoader;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/example-loader';
});

it('classifies each kind of example', function (string $name, string $file, string $source, ExampleKind $kind): void {
    new Filesystem()->dumpFile($this->sourceRoot . '/' . $file, $source);

    $example = new ExampleLoader()->load($this->sourceRoot, $name, 'forms/x.md', 7);

    expect($example->kind)->toBe($kind)
        ->and($example->name)->toBe($name)
        ->and($example->file)->toBe(realpath($this->sourceRoot . '/' . $file));
})->with([
    'a schema component' => [
        'kinds/component',
        'kinds/component.php',
        "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name');\n",
        ExampleKind::Schema,
    ],
    'a list of schema components' => [
        'kinds/components',
        'kinds/components.php',
        "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn [TextInput::make('first'), TextInput::make('last')];\n",
        ExampleKind::Schema,
    ],
    'a closure taking a table' => [
        'kinds/table',
        'kinds/table.php',
        "<?php\n\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table;\n",
        ExampleKind::Table,
    ],
    'an action' => [
        'kinds/action',
        'kinds/action.php',
        "<?php\n\nuse Sylament\\Actions\\Action;\n\nreturn Action::make('compose');\n",
        ExampleKind::Action,
    ],
    'a page declared in the file' => [
        'kinds/page',
        'kinds/page.php',
        "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class ExampleLoaderTestPage extends Page\n{\n}\n\nreturn ExampleLoaderTestPage::class;\n",
        ExampleKind::Page,
    ],
    'a resource declared in the file' => [
        'kinds/resource',
        'kinds/resource.php',
        "<?php\n\nuse Sylament\\Panels\\Resources\\Resource;\n\nfinal class ExampleLoaderTestResource extends Resource\n{\n}\n\nreturn ExampleLoaderTestResource::class;\n",
        ExampleKind::Resource,
    ],
    'a twig template' => [
        'kinds/template',
        'kinds/template.html.twig',
        "<twig:SylamentSupport:Badge>New</twig:SylamentSupport:Badge>\n",
        ExampleKind::Twig,
    ],
]);

it('refuses a name that leaves the source root', function (): void {
    expect(fn(): mixed => new ExampleLoader()->load($this->sourceRoot, '../secret', 'forms/x.md', 7))
        ->toThrow(CompileError::class, 'forms/x.md:7: the example name "../secret" leaves the source root');
});

it('refuses a missing example naming the page line', function (): void {
    expect(fn(): mixed => new ExampleLoader()->load($this->sourceRoot, 'forms/missing', 'forms/x.md', 7))
        ->toThrow(CompileError::class, 'forms/x.md:7: no example "forms/missing": write forms/missing.php or forms/missing.html.twig');
});

it('refuses a value of no known kind', function (): void {
    new Filesystem()->dumpFile($this->sourceRoot . '/kinds/string.php', "<?php\n\nreturn 'name';\n");

    expect(fn(): mixed => new ExampleLoader()->load($this->sourceRoot, 'kinds/string', 'forms/x.md', 7))
        ->toThrow(CompileError::class, 'forms/x.md:7: the example "kinds/string" returns string');
});

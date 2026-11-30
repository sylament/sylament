<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\Example;
use Sylament\Website\Example\ExampleKind;
use Sylament\Website\Example\ShownCode;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/shown-code';
});

it('shows the use lines and the expression without return', function (): void {
    $file = $this->sourceRoot . '/schema.php';
    new Filesystem()->dumpFile($file, "<?php\n\ndeclare(strict_types=1);\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name');\n");

    expect(new ShownCode()->of(new Example('schema', $file, ExampleKind::Schema, null)))
        ->toBe("use Sylament\\Forms\\Components\\TextInput;\n\nTextInput::make('name')");
});

it('slices the expression past multibyte text before it', function (): void {
    $file = $this->sourceRoot . '/multibyte.php';
    new Filesystem()->dumpFile($file, "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\n// Ľahký príklad — krátky.\nreturn TextInput::make('name')->label('Meno a priezvisko');\n");

    expect(new ShownCode()->of(new Example('multibyte', $file, ExampleKind::Schema, null)))
        ->toBe("use Sylament\\Forms\\Components\\TextInput;\n\nTextInput::make('name')->label('Meno a priezvisko')");
});

it('shows a table example as the closure result', function (string $closure): void {
    $file = $this->sourceRoot . '/table-' . md5($closure) . '.php';
    new Filesystem()->dumpFile($file, "<?php\n\ndeclare(strict_types=1);\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn {$closure};\n");

    expect(new ShownCode()->of(new Example('table', $file, ExampleKind::Table, null)))
        ->toBe("use Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\n\$table\n    ->records(fn (): array => [['name' => 'Lamp']])\n    ->columns([\n        TextColumn::make('name'),\n    ])");
})->with([
    'an arrow function' => "fn (Table \$table): Table => \$table\n    ->records(fn (): array => [['name' => 'Lamp']])\n    ->columns([\n        TextColumn::make('name'),\n    ])",
    'a closure returning it' => "function (Table \$table): Table {\n    return \$table\n        ->records(fn (): array => [['name' => 'Lamp']])\n        ->columns([\n            TextColumn::make('name'),\n        ]);\n}",
]);

it('shows a page example as its class', function (): void {
    $file = $this->sourceRoot . '/page.php';
    $class = "/**\n * The settings page.\n */\n#[AsLiveComponent]\nfinal class ShownCodeTestPage extends Page\n{\n}";
    new Filesystem()->dumpFile($file, "<?php\n\ndeclare(strict_types=1);\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n{$class}\n\nreturn ShownCodeTestPage::class;\n");

    expect(new ShownCode()->of(new Example('page', $file, ExampleKind::Page, null)))
        ->toBe("use Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n{$class}");
});

it('shows a twig example as its template', function (): void {
    $file = $this->sourceRoot . '/badge.html.twig';
    $template = "{# A badge #}\n<twig:SylamentSupport:Badge color=\"success\">New</twig:SylamentSupport:Badge>\n";
    new Filesystem()->dumpFile($file, $template);

    expect(new ShownCode()->of(new Example('badge', $file, ExampleKind::Twig, $template)))->toBe($template);
});

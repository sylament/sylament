<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\CompileError;
use Sylament\Website\Example\ShownCode;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/shown-code';
});

it('shows the use lines and the expression without return', function (): void {
    $file = $this->sourceRoot . '/schema.php';
    new Filesystem()->dumpFile($file, "<?php\n\ndeclare(strict_types=1);\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name');\n");

    expect(new ShownCode()->of('schema', $file))
        ->toBe("use Sylament\\Forms\\Components\\TextInput;\n\nTextInput::make('name')");
});

it('slices the expression past multibyte text before it', function (): void {
    $file = $this->sourceRoot . '/multibyte.php';
    new Filesystem()->dumpFile($file, "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\n// Ľahký príklad — krátky.\nreturn TextInput::make('name')->label('Meno a priezvisko');\n");

    expect(new ShownCode()->of('multibyte', $file))
        ->toBe("use Sylament\\Forms\\Components\\TextInput;\n\nTextInput::make('name')->label('Meno a priezvisko')");
});

it('shows a table example as the closure result', function (string $closure): void {
    $file = $this->sourceRoot . '/table-' . md5($closure) . '.php';
    new Filesystem()->dumpFile($file, "<?php\n\ndeclare(strict_types=1);\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn {$closure};\n");

    expect(new ShownCode()->of('table', $file))
        ->toBe("use Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\n\$table\n    ->records(fn (): array => [['name' => 'Lamp']])\n    ->columns([\n        TextColumn::make('name'),\n    ])");
})->with([
    'an arrow function' => "fn (Table \$table): Table => \$table\n    ->records(fn (): array => [['name' => 'Lamp']])\n    ->columns([\n        TextColumn::make('name'),\n    ])",
    'a closure returning it' => "function (Table \$table): Table {\n    return \$table\n        ->records(fn (): array => [['name' => 'Lamp']])\n        ->columns([\n            TextColumn::make('name'),\n        ]);\n}",
]);

it('shows a table example as the closure result when its Table import is aliased', function (): void {
    $file = $this->sourceRoot . '/table-aliased.php';
    new Filesystem()->dumpFile($file, "<?php\n\nuse Sylament\\Tables\\Table as T;\n\nreturn fn (T \$table): T => \$table\n    ->striped();\n");

    expect(new ShownCode()->of('table-aliased', $file))
        ->toBe("use Sylament\\Tables\\Table as T;\n\n\$table\n    ->striped()");
});

it('shows a closure that takes no table whole', function (): void {
    $file = $this->sourceRoot . '/closure.php';
    new Filesystem()->dumpFile($file, "<?php\n\nreturn fn (string \$name): string => \$name;\n");

    expect(new ShownCode()->of('closure', $file))
        ->toBe('fn (string $name): string => $name');
});

it('shows a class the file returns by name whole, with its namespace, and hides the return', function (): void {
    $file = $this->sourceRoot . '/provider.php';
    $class = "final class ShownCodeTestPanelProvider extends PanelProvider\n{\n    public function panel(Panel \$panel): Panel\n    {\n        return \$panel\n            ->id('admin');\n    }\n}";
    new Filesystem()->dumpFile($file, "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Panels;\n\nuse Sylament\\Panels\\Panel;\nuse Sylament\\Panels\\PanelProvider;\n\n{$class}\n\nreturn ShownCodeTestPanelProvider::class;\n");

    expect(new ShownCode()->of('provider', $file))
        ->toBe("namespace App\\Panels;\n\nuse Sylament\\Panels\\Panel;\nuse Sylament\\Panels\\PanelProvider;\n\n{$class}");
});

it('shows a returned class name the file does not declare', function (): void {
    $file = $this->sourceRoot . '/class-name.php';
    new Filesystem()->dumpFile($file, "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::class;\n");

    expect(new ShownCode()->of('class-name', $file))
        ->toBe("use Sylament\\Forms\\Components\\TextInput;\n\nTextInput::class");
});

it('shows a page example as its class', function (): void {
    $file = $this->sourceRoot . '/page.php';
    $class = "/**\n * The settings page.\n */\n#[AsLiveComponent]\nfinal class ShownCodeTestPage extends Page\n{\n}";
    new Filesystem()->dumpFile($file, "<?php\n\ndeclare(strict_types=1);\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n{$class}\n\nreturn ShownCodeTestPage::class;\n");

    expect(new ShownCode()->of('page', $file))
        ->toBe("use Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n{$class}");
});

it('shows a returned list as its components one after another, without brackets or commas', function (): void {
    $file = $this->sourceRoot . '/list.php';
    new Filesystem()->dumpFile($file, "<?php\n\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn [\n    TextInput::make('quantity')\n        ->integer(),\n    Select::make('currency')\n        ->options([\n            'eur' => 'Euro',\n        ]),\n];\n");

    expect(new ShownCode()->of('list', $file))
        ->toBe("use Sylament\\Forms\\Components\\Select;\nuse Sylament\\Forms\\Components\\TextInput;\n\nTextInput::make('quantity')\n    ->integer()\n\nSelect::make('currency')\n    ->options([\n        'eur' => 'Euro',\n    ])");
});

it('shows a returned list with a key or a spread as written', function (string $list): void {
    $file = $this->sourceRoot . '/list-' . md5($list) . '.php';
    new Filesystem()->dumpFile($file, "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn {$list};\n");

    expect(new ShownCode()->of('list', $file))
        ->toBe("use Sylament\\Forms\\Components\\TextInput;\n\n{$list}");
})->with([
    'a key' => "[\n    'name' => TextInput::make('name'),\n]",
    'a spread' => "[\n    ...[TextInput::make('name')],\n]",
]);

it('shows a twig example as its template', function (): void {
    $file = $this->sourceRoot . '/badge.html.twig';
    $template = "{# A badge #}\n<twig:SylamentSupport:Badge color=\"success\">New</twig:SylamentSupport:Badge>\n";
    new Filesystem()->dumpFile($file, $template);

    expect(new ShownCode()->of('badge', $file))->toBe($template);
});

it('refuses an example with a second return', function (): void {
    $file = $this->sourceRoot . '/two-returns.php';
    new Filesystem()->dumpFile($file, "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('a');\n\nreturn TextInput::make('b');\n");

    expect(fn(): string => new ShownCode()->of('two-returns', $file))
        ->toThrow(CompileError::class, 'two-returns.php:7:');
});

it('refuses a statement above the return', function (): void {
    $file = $this->sourceRoot . '/helper.php';
    new Filesystem()->dumpFile($file, "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\n\$label = 'Name';\n\nreturn TextInput::make('a')->label(\$label);\n");

    expect(fn(): string => new ShownCode()->of('helper', $file))
        ->toThrow(CompileError::class, 'helper.php:5:');
});

it('refuses a statement after the return', function (): void {
    $file = $this->sourceRoot . '/after.php';
    new Filesystem()->dumpFile($file, "<?php\n\nreturn 1;\n\necho 'x';\n");

    expect(fn(): string => new ShownCode()->of('after', $file))
        ->toThrow(CompileError::class, 'after.php:5:');
});

it('shows an enum and the namespace an example declares', function (): void {
    $file = $this->sourceRoot . '/enum.php';
    $enum = "/**\n * A status.\n */\nenum ShownCodeTestStatus: string\n{\n    case Draft = 'draft';\n}";
    new Filesystem()->dumpFile($file, "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Docs;\n\nuse Sylament\\Forms\\Components\\TextInput;\n\n{$enum}\n\nreturn TextInput::make('a');\n");

    expect(new ShownCode()->of('enum', $file))
        ->toBe("namespace App\\Docs;\n\nuse Sylament\\Forms\\Components\\TextInput;\n\n{$enum}\n\nTextInput::make('a')");
});

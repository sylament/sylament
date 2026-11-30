<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\Filesystem\Filesystem;

it('lists the pages without requiring the other example files', function (): void {
    $sourceRoot = WorkerDirectory::path() . '/website/example-class-loader';
    $filesystem = new Filesystem();
    $filesystem->dumpFile($sourceRoot . '/pages/base.php', "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\n\nabstract class ExampleClassLoaderTestBasePage extends Page\n{\n}\n\nreturn null;\n");
    $filesystem->dumpFile($sourceRoot . '/pages/settings.php', "<?php\n\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class ExampleClassLoaderTestPage extends ExampleClassLoaderTestBasePage\n{\n}\n\nreturn ExampleClassLoaderTestPage::class;\n");
    $filesystem->dumpFile($sourceRoot . '/forms/shelf.php', "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nenum ExampleClassLoaderTestShelf: string\n{\n    case Top = 'top';\n}\n\nreturn TextInput::make('shelf');\n");

    ExampleClassLoader::register($sourceRoot);

    expect(ExampleClassLoader::pageClasses())
        ->toContain('ExampleClassLoaderTestPage')
        ->not->toContain('ExampleClassLoaderTestBasePage')
        ->and(enum_exists('ExampleClassLoaderTestShelf', autoload: false))->toBeFalse()
        ->and(enum_exists('ExampleClassLoaderTestShelf'))->toBeTrue();
});

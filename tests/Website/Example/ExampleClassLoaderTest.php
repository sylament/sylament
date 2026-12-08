<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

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

it('exports the map with source-relative files', function (): void {
    $sourceRoot = WorkerDirectory::path() . '/website/example-class-loader-export';
    new Filesystem()->dumpFile($sourceRoot . '/pages/export.php', "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class ExampleClassLoaderTestExportPage extends Page\n{\n}\n\nreturn ExampleClassLoaderTestExportPage::class;\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($sourceRoot);

    $map = ExampleClassLoader::exportMap();

    expect($map)->toHaveKey('exampleclassloadertestexportpage')
        ->and($map['exampleclassloadertestexportpage']['file'])->toBe('pages/export.php');

    foreach ($map as $entry) {
        expect($entry['file'])->not->toStartWith('/');
    }
});

it('serves the same page classes from an exported map', function (): void {
    $sourceRoot = WorkerDirectory::path() . '/website/example-class-loader-map';
    new Filesystem()->dumpFile($sourceRoot . '/pages/mapped.php', "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class ExampleClassLoaderTestMappedPage extends Page\n{\n}\n\nreturn ExampleClassLoaderTestMappedPage::class;\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($sourceRoot);

    $pages = ExampleClassLoader::pageClasses();
    $map = ExampleClassLoader::exportMap();

    ExampleClassLoader::reset();
    ExampleClassLoader::registerMap($sourceRoot, $map);

    expect(ExampleClassLoader::pageClasses())->toBe($pages)
        ->and($pages)->toBe(['ExampleClassLoaderTestMappedPage'])
        ->and(class_exists('ExampleClassLoaderTestMappedPage'))->toBeTrue();
});

it('lists the classes of a directory without requiring their files, from a parsed or an exported map', function (): void {
    $sourceRoot = WorkerDirectory::path() . '/website/example-class-loader-directory';
    $filesystem = new Filesystem();
    $filesystem->dumpFile($sourceRoot . '/fixtures/Entity/Shelf.php', "<?php\n\nfinal class ExampleClassLoaderTestShelfEntity\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/fixtures/Entity/Book.php', "<?php\n\nfinal class ExampleClassLoaderTestBookEntity\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/fixtures/Other/Lamp.php', "<?php\n\nfinal class ExampleClassLoaderTestLamp\n{\n}\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($sourceRoot);

    $classes = ExampleClassLoader::classesIn($sourceRoot . '/fixtures/Entity');
    $map = ExampleClassLoader::exportMap();

    ExampleClassLoader::reset();
    ExampleClassLoader::registerMap($sourceRoot, $map);

    expect($classes)->toBe(['ExampleClassLoaderTestBookEntity', 'ExampleClassLoaderTestShelfEntity'])
        ->and(ExampleClassLoader::classesIn($sourceRoot . '/fixtures/Entity'))->toBe($classes)
        ->and(class_exists('ExampleClassLoaderTestBookEntity', autoload: false))->toBeFalse();
});

it('refuses an example file outside the source root with a client error', function (): void {
    $directory = WorkerDirectory::path() . '/website/example-class-loader-outside';
    $filesystem = new Filesystem();
    $filesystem->dumpFile($directory . '/source/inside.php', "<?php\n\nreturn 'inside';\n");
    $filesystem->dumpFile($directory . '/outside.php', "<?php\n\nreturn 'outside';\n");
    $filesystem->dumpFile($directory . '/source-sibling/sibling.php', "<?php\n\nreturn 'sibling';\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($directory . '/source');

    expect(ExampleClassLoader::requireOnce($directory . '/source/inside.php', $directory . '/source'))->toBe('inside')
        ->and(fn(): mixed => ExampleClassLoader::requireOnce($directory . '/source/../outside.php', $directory . '/source'))->toThrow(BadRequestHttpException::class)
        ->and(fn(): mixed => ExampleClassLoader::requireOnce($directory . '/source-sibling/sibling.php', $directory . '/source'))->toThrow(BadRequestHttpException::class);
});

it('refuses a missing example file with a client error, as it refuses one outside the source root', function (): void {
    $directory = WorkerDirectory::path() . '/website/example-class-loader-missing';
    new Filesystem()->dumpFile($directory . '/source/inside.php', "<?php\n\nreturn 'inside';\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($directory . '/source');

    expect(fn(): mixed => ExampleClassLoader::requireOnce($directory . '/source/missing.php', $directory . '/source'))->toThrow(BadRequestHttpException::class);
});

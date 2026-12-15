<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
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

it('leaves out of the pages one whose file every tag shows with no-preview, from a parsed or an exported map', function (): void {
    $sourceRoot = WorkerDirectory::path() . '/website/example-class-loader-code-only';
    $filesystem = new Filesystem();
    $filesystem->remove($sourceRoot);

    $page = static fn(string $class): string => "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class {$class} extends Page\n{\n}\n\nreturn {$class}::class;\n";
    $filesystem->dumpFile($sourceRoot . '/panels/pages/code.php', $page('ExampleClassLoaderTestCodePage'));
    $filesystem->dumpFile($sourceRoot . '/panels/pages/shown.php', $page('ExampleClassLoaderTestShownPage'));
    $filesystem->dumpFile($sourceRoot . '/panels/pages/unnamed.php', $page('ExampleClassLoaderTestUnnamedPage'));
    $filesystem->dumpFile($sourceRoot . '/panels/pages.md', "---\ntitle: Pages\ndescription: A page.\n---\n\n<Example name=\"panels/pages/code\" no-preview />\n\n<Example name=\"panels/pages/shown\" />\n\n<Example name=\"panels/pages/shown\" no-preview />\n\n```md\n<Example name=\"panels/pages/unnamed\" no-preview />\n```\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($sourceRoot);

    $pages = ExampleClassLoader::pageClasses();
    $map = ExampleClassLoader::exportMap();

    ExampleClassLoader::reset();
    ExampleClassLoader::registerMap($sourceRoot, $map);

    expect($pages)->toBe(['ExampleClassLoaderTestShownPage', 'ExampleClassLoaderTestUnnamedPage'])
        ->and(ExampleClassLoader::pageClasses())->toBe($pages);
});

it('lists the resources, the fixture services and the fixture entities without requiring their files', function (): void {
    $sourceRoot = WorkerDirectory::path() . '/website/example-class-loader-resources';
    $filesystem = new Filesystem();
    $filesystem->remove($sourceRoot);
    $filesystem->dumpFile($sourceRoot . '/forms/resource.php', "<?php\n\nuse Sylament\\Panels\\Resources\\Resource;\n\nabstract class ExampleClassLoaderTestBaseResource extends Resource\n{\n}\n\nfinal class ExampleClassLoaderTestResource extends ExampleClassLoaderTestBaseResource\n{\n}\n\nreturn ExampleClassLoaderTestResource::class;\n");
    $filesystem->dumpFile($sourceRoot . '/fixtures/Entity/Lamp.php', "<?php\n\nnamespace App\\Entity;\n\nfinal class Lamp\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/forms/bulb.php', "<?php\n\nnamespace App\\Entity;\n\nfinal class Bulb\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/fixtures/Enum/Shade.php', "<?php\n\nnamespace App\\Enum;\n\nenum Shade: string\n{\n    case Dark = 'dark';\n}\n");
    $filesystem->dumpFile($sourceRoot . '/fixtures/DataFixtures/LampFixtures.php', "<?php\n\nnamespace App\\DataFixtures;\n\nfinal class LampFixtures\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/fixtures/Directory/LampCatalogue.php', "<?php\n\nnamespace App\\Directory;\n\nfinal class LampCatalogue\n{\n}\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($sourceRoot);

    expect(ExampleClassLoader::resourceClasses())->toBe(['ExampleClassLoaderTestResource'])
        ->and(ExampleClassLoader::fixtureServiceClasses())->toBe(['App\Directory\LampCatalogue'])
        ->and(ExampleClassLoader::fixtureEntityClass('Lamp'))->toBe('App\Entity\Lamp')
        ->and(ExampleClassLoader::fixtureEntityClass('Bulb'))->toBeNull()
        ->and(ExampleClassLoader::fixtureEntityClass('Nope'))->toBeNull()
        ->and(class_exists('ExampleClassLoaderTestResource', autoload: false))->toBeFalse()
        ->and(class_exists('App\Directory\LampCatalogue', autoload: false))->toBeFalse();
});

it('lists the classes under fixtures/ whose parent chain reaches a class, through a fixture parent', function (): void {
    $sourceRoot = WorkerDirectory::path() . '/website/example-class-loader-extending';
    $filesystem = new Filesystem();
    $filesystem->remove($sourceRoot);
    $filesystem->dumpFile($sourceRoot . '/fixtures/Tests/Base.php', "<?php\n\nnamespace App\\Tests;\n\nuse PHPUnit\\Framework\\TestCase;\n\nabstract class ExampleClassLoaderTestBase extends TestCase\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/fixtures/Tests/Leaf.php', "<?php\n\nnamespace App\\Tests;\n\nfinal class ExampleClassLoaderTestLeaf extends ExampleClassLoaderTestBase\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/fixtures/Plain.php', "<?php\n\nnamespace App;\n\nfinal class ExampleClassLoaderTestPlain\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/forms/outside.php', "<?php\n\nuse PHPUnit\\Framework\\TestCase;\n\nfinal class ExampleClassLoaderTestOutside extends TestCase\n{\n}\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($sourceRoot);

    expect(ExampleClassLoader::fixtureClassesExtending(TestCase::class))->toBe([
        'App\Tests\ExampleClassLoaderTestBase' => 'fixtures/Tests/Base.php',
        'App\Tests\ExampleClassLoaderTestLeaf' => 'fixtures/Tests/Leaf.php',
    ]);
});

it("gives each framed example a panel holding its file's pages, or its resources when a tag frames one, from a parsed or an exported map", function (): void {
    $sourceRoot = WorkerDirectory::path() . '/website/example-class-loader-framed';
    $filesystem = new Filesystem();
    $filesystem->remove($sourceRoot);

    $resource = static fn(string $class): string => "<?php\n\nuse Sylament\\Panels\\Resources\\Pages\\ListRecords;\nuse Sylament\\Panels\\Resources\\RelationManagers\\RelationManager;\nuse Sylament\\Panels\\Resources\\Resource;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\nfinal class {$class} extends Resource\n{\n}\n\n#[AsLiveComponent]\nfinal class {$class}List extends ListRecords\n{\n}\n\n#[AsLiveComponent]\nfinal class {$class}Manager extends RelationManager\n{\n}\n\nreturn {$class}::class;\n";
    $filesystem->dumpFile($sourceRoot . '/panels/pages/nesting.php', "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class ExampleClassLoaderTestParentPage extends Page\n{\n}\n\n#[AsLiveComponent]\nfinal class ExampleClassLoaderTestChildPage extends Page\n{\n}\n\nreturn ExampleClassLoaderTestChildPage::class;\n");
    $filesystem->dumpFile($sourceRoot . '/panels/resources/framed.php', $resource('ExampleClassLoaderTestFramedResource'));
    $filesystem->dumpFile($sourceRoot . '/panels/resources/inline.php', $resource('ExampleClassLoaderTestInlineResource'));
    $filesystem->dumpFile($sourceRoot . '/fixtures/Pages/Shared.php', "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class ExampleClassLoaderTestFixturePage extends Page\n{\n}\n");
    $filesystem->dumpFile($sourceRoot . '/panels.md', "---\ntitle: Panels\ndescription: A page.\n---\n\n<Example name=\"panels/pages/nesting\" />\n\n<Example name=\"panels/resources/framed\" page=\"index\" />\n\n<Example name=\"panels/resources/inline\" />\n");

    ExampleClassLoader::reset();
    ExampleClassLoader::register($sourceRoot);

    $framed = ExampleClassLoader::framedExamples();
    $map = ExampleClassLoader::exportMap();

    expect($framed)->toBe([
        'panels/pages/nesting' => ['pages' => ['ExampleClassLoaderTestChildPage', 'ExampleClassLoaderTestParentPage'], 'resources' => []],
        'panels/resources/framed' => ['pages' => [], 'resources' => ['ExampleClassLoaderTestFramedResource']],
    ])
        ->and(ExampleClassLoader::pageClasses())->toBe(['ExampleClassLoaderTestChildPage', 'ExampleClassLoaderTestFixturePage', 'ExampleClassLoaderTestParentPage'])
        ->and(ExampleClassLoader::resourceComponentClasses())->toBe(['ExampleClassLoaderTestFramedResourceList', 'ExampleClassLoaderTestFramedResourceManager', 'ExampleClassLoaderTestInlineResourceList', 'ExampleClassLoaderTestInlineResourceManager']);

    ExampleClassLoader::reset();
    ExampleClassLoader::registerMap($sourceRoot, $map);

    expect(ExampleClassLoader::framedExamples())->toBe($framed);
});

it('keeps the tests of the testing pages out of every list the served kernel registers and never loads them', function (): void {
    $sourceRoot = dirname(__DIR__, 3) . '/docs/public';

    ExampleClassLoader::reset();
    ExampleClassLoader::register($sourceRoot);

    $map = ExampleClassLoader::exportMap();
    $tests = array_keys(array_filter($map, static fn(array $entry): bool => str_contains($entry['file'], '/testing/')));
    $registered = [
        ...ExampleClassLoader::pageClasses(),
        ...ExampleClassLoader::resourceClasses(),
        ...ExampleClassLoader::resourceComponentClasses(),
        ...ExampleClassLoader::fixtureServiceClasses(),
    ];

    foreach (ExampleClassLoader::framedExamples() as $panel) {
        $registered = [...$registered, ...$panel['pages'], ...$panel['resources']];
    }

    ExampleClassLoader::reset();

    expect($tests)->not->toBeEmpty()
        ->and(array_filter($tests, static fn(string $key): bool => ! $map[$key]['codeOnly']))->toBe([])
        ->and(array_filter($tests, static fn(string $key): bool => in_array($map[$key]['class'], $registered, true)))->toBe([])
        ->and(array_filter($tests, static fn(string $key): bool => class_exists($map[$key]['class'], autoload: false)))->toBe([]);
});

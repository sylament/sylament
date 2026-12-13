<?php

declare(strict_types=1);

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Commands\MakePageCommand;
use Sylament\Panels\Commands\MakeResourceCommand;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Sylament\Tests\Fixtures\Entity\ShelfZone;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Component\Process\Process;

beforeEach(function (): void {
    $this->resources = fn(string $namespace = 'Sylament/Makers/Resources'): string => $this::makerProject() . "/src/{$namespace}/Ateliers";
    $this->run = fn(array $input = [], string $panel = 'makers') => $this->registeredMakerTester('make:sylament-resource')->execute([
        'model' => 'Atelier',
        '--model-namespace' => 'Sylament\Tests\Fixtures\Entity',
        '--panel' => $panel,
        ...$input,
    ], ['interactive' => false]);
});

it('writes the resource and its list, create and edit pages where the panel discovers resources, and prints no registration reminder', function (): void {
    $this->mapMakerNamespace();
    $tester = $this->registeredMakerTester('make:sylament-resource');

    $tester->execute(['model' => 'Atelier', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity', '--panel' => 'makers', '--record-title-attribute' => 'name'], ['interactive' => false]);

    $directory = ($this->resources)();
    $resource = (string) file_get_contents("{$directory}/AtelierResource.php");

    expect($resource)->toContain(
        'namespace App\Sylament\Makers\Resources\Ateliers;',
        'final class AtelierResource extends Resource',
        'protected static ?string $recordClass = Atelier::class;',
        "protected static string|BackedEnum|null \$navigationIcon = 'heroicons:rectangle-stack';",
        "protected static ?string \$recordTitleAttribute = 'name';",
        'public function form(Schema $schema): Schema',
        'public function table(Table $table): Table',
        "'index' => ListAteliers::route('/'),",
        "'create' => CreateAtelier::route('/create'),",
        "'edit' => EditAtelier::route('/{record}/edit'),",
    )
        ->and((string) file_get_contents("{$directory}/Pages/ListAteliers.php"))->toContain('#[AsLiveComponent]', 'extends ListRecords', 'public function getHeaderActions(): array', 'CreateAction::make()')
        ->and((string) file_get_contents("{$directory}/Pages/CreateAtelier.php"))->toContain('#[AsLiveComponent]', 'extends CreateRecord', 'protected static string $resource = AtelierResource::class;')
        ->and((string) file_get_contents("{$directory}/Pages/EditAtelier.php"))->toContain('#[AsLiveComponent]', 'extends EditRecord', 'DeleteAction::make()')
        ->and($tester->getDisplay())->toContain('Sylament resource [App\Sylament\Makers\Resources\Ateliers\AtelierResource] created successfully.')
        ->not->toContain('Make sure to register');
});

it('fills the form and the table with the title attribute when it is given and --generate is not', function (): void {
    $this->mapMakerNamespace();

    ($this->run)(['--record-title-attribute' => 'name']);

    $resource = (string) file_get_contents(($this->resources)() . '/AtelierResource.php');

    expect($resource)->toContain("TextInput::make('name')", '->required()', '->maxLength(255)', "TextColumn::make('name')", '->searchable()');
});

it('leaves the form and the table empty when it has neither a title attribute nor --generate', function (): void {
    $this->mapMakerNamespace();

    ($this->run)();

    expect((string) file_get_contents(($this->resources)() . '/AtelierResource.php'))->not->toContain('TextInput', 'TextColumn')
        ->and(file_get_contents(($this->resources)() . '/AtelierResource.php'))->toContain("            //\n");
});

it("generates the form and the table from the entity's mapping with --generate", function (): void {
    $this->mapMakerNamespace();
    $tester = $this->registeredMakerTester('make:sylament-resource');

    $tester->execute(['model' => 'TypeSampler', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity', '--panel' => 'makers', '--generate' => true], ['interactive' => false]);

    $resource = (string) file_get_contents($this::makerProject() . '/src/Sylament/Makers/Resources/TypeSamplers/TypeSamplerResource.php');

    expect($resource)->toContain("TextInput::make('email')", "Select::make('zone')", 'use ' . ShelfZone::class . ';', "TextColumn::make('createdAt')")
        ->not->toContain("make('id')", "make('revision')", "make('metadata')")
        ->and($tester->getDisplay())->toContain('Skipped the "metadata" field', 'Skipped the embedded "label" field');
});

it("goes in the default panel's convention, with the reminder, when the panel discovers no resources", function (): void {
    $this->mapMakerNamespace();
    $tester = $this->registeredMakerTester('make:sylament-resource');

    $tester->execute(['model' => 'Atelier', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity', '--panel' => 'admin'], ['interactive' => false]);

    expect($this::makerProject() . '/src/Sylament/Resources/Ateliers/AtelierResource.php')->toBeFile()
        ->and($tester->getDisplay())->toContain('Sylament resource [App\Sylament\Resources\Ateliers\AtelierResource] created successfully.', 'Make sure to register the resource with [resources()] or discover it with [discoverResources()] in the panel service provider.');
});

it("goes in a studly directory of the panel's id beside the default panel", function (): void {
    $this->mapMakerNamespace();

    ($this->run)(panel: 'pages');

    expect($this::makerProject() . '/src/Sylament/Pages/Resources/Ateliers/AtelierResource.php')->toBeFile();
});

it('refuses, naming every existing file, to overwrite what exists, and overwrites it with --force', function (): void {
    $this->mapMakerNamespace();
    ($this->run)();
    $directory = ($this->resources)();
    file_put_contents("{$directory}/AtelierResource.php", '<?php // mine');
    $tester = $this->registeredMakerTester('make:sylament-resource');
    $arguments = ['model' => 'Atelier', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity', '--panel' => 'makers'];

    expect(fn() => $tester->execute($arguments, ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, "{$directory}/AtelierResource.php, {$directory}/Pages/ListAteliers.php, {$directory}/Pages/CreateAtelier.php, {$directory}/Pages/EditAtelier.php already exist: run the command again with --force to overwrite them.")
        ->and(file_get_contents("{$directory}/AtelierResource.php"))->toBe('<?php // mine');

    $tester->execute([...$arguments, '--force' => true], ['interactive' => false]);

    expect(file_get_contents("{$directory}/AtelierResource.php"))->toContain('final class AtelierResource');
});

it('refuses an entity that does not exist, one Doctrine does not map, and a title attribute the entity lacks, before it writes', function (array $input, string $message): void {
    $this->mapMakerNamespace();
    $tester = $this->registeredMakerTester('make:sylament-resource');

    expect(fn() => $tester->execute(['--panel' => 'makers', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity', ...$input], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, $message)
        ->and($this::makerProject() . '/src')->not->toBeDirectory();
})->with([
    'a missing class' => [['model' => 'Ghost'], 'No class Sylament\Tests\Fixtures\Entity\Ghost exists: create the entity first, for instance with make:entity.'],
    'a class Doctrine does not map' => [['model' => ShelfZone::class], 'Doctrine maps no Sylament\Tests\Fixtures\Entity\ShelfZone: a resource lists the records of an entity.'],
    'a title attribute the entity lacks' => [['model' => 'Atelier', '--record-title-attribute' => 'nickname'], 'Sylament\Tests\Fixtures\Entity\Atelier maps no "nickname" field.'],
    'a title attribute that is an association' => [['model' => 'Atelier', '--record-title-attribute' => 'lease'], 'Sylament\Tests\Fixtures\Entity\Atelier maps no "lease" field.'],
]);

it('refuses to run without DoctrineBundle, naming the package to install, before it writes', function (): void {
    $this->mapMakerNamespace();
    $tester = $this->makerTester(new MakeResourceCommand($this::getContainer()->get(PanelRegistry::class), null));

    expect(fn() => $tester->execute(['model' => 'Atelier', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity', '--panel' => 'makers'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, 'doctrine/doctrine-bundle')
        ->and($this::makerProject() . '/src')->not->toBeDirectory();
});

it("asks for the entity, the title attribute, the panel and whether to generate, in Filament's order, when it is given none", function (): void {
    $this->mapMakerNamespace();
    $tester = $this->registeredMakerTester('make:sylament-resource');
    $tester->setInputs(['Atelier', 'name', 'makers', 'yes']);

    $tester->execute(['--model-namespace' => 'Sylament\Tests\Fixtures\Entity']);

    $display = $tester->getDisplay();

    expect(mb_strpos($display, 'Which entity is the resource for?'))->toBeLessThan((int) mb_strpos($display, 'What is the title attribute for this entity?'))
        ->and(mb_strpos($display, 'What is the title attribute for this entity?'))->toBeLessThan((int) mb_strpos($display, 'Which panel would you like to create this in?'))
        ->and(mb_strpos($display, 'Which panel would you like to create this in?'))->toBeLessThan((int) mb_strpos($display, "Should the form and table be generated from the entity's Doctrine mapping?"))
        ->and((string) file_get_contents(($this->resources)() . '/AtelierResource.php'))->toContain("protected static ?string \$recordTitleAttribute = 'name';", "TextInput::make('name')")
        ->and($display)->toContain('Skipped the "easels" association');
});

it('writes the resource and the pages the resource pages show for a blog post', function (): void {
    $source = $this->mapMakerNamespace();
    $tester = $this->makerTester(new MakeResourceCommand($this::panelRegistryOf(Panel::make()->id('admin')), $this->mapDocsBlogEntities()));

    $tester->execute(['model' => 'Post', '--generate' => true, '--record-title-attribute' => 'title'], ['interactive' => false]);

    $written = "{$source}/Sylament/Resources/Posts";
    $docs = DocumentationFiles::repositoryRoot() . '/docs/public/panels';

    expect(file_get_contents("{$docs}/resources/post-resource.php"))->toBe(file_get_contents("{$written}/PostResource.php") . "\nreturn PostResource::class;\n")
        ->and(file_get_contents("{$docs}/list-records/list-posts.php"))->toBe(file_get_contents("{$written}/Pages/ListPosts.php") . "\nreturn ListPosts::class;\n")
        ->and(file_get_contents("{$docs}/create-record/create-post.php"))->toBe(file_get_contents("{$written}/Pages/CreatePost.php") . "\nreturn CreatePost::class;\n")
        ->and(file_get_contents("{$docs}/edit-record/edit-post.php"))->toBe(file_get_contents("{$written}/Pages/EditPost.php") . "\nreturn EditPost::class;\n");
});

it('writes a resource, its pages and a relation manager that PHPStan accepts at level max, unedited', function (): void {
    $source = $this->mapMakerNamespace();
    ($this->run)(['--generate' => true, '--record-title-attribute' => 'name']);
    $this->registeredMakerTester('make:sylament-relation-manager')->execute([
        'resource' => 'AtelierResource',
        'relationship' => 'apprentices',
        'recordTitleAttribute' => 'id',
        '--panel' => 'makers',
        '--generate' => true,
    ], ['interactive' => false]);
    $pages = $this->makerTester(new MakePageCommand($this::getContainer()->get(PanelRegistry::class), $this::getContainer()->get(ManagerRegistry::class), $this::makerProject() . '/templates'));
    $pages->execute(['name' => 'Settings', '--panel' => 'makers'], ['interactive' => false]);
    $pages->execute(['name' => 'Preview', '--panel' => 'makers', '--resource' => 'AtelierResource'], ['interactive' => false]);
    $pages->execute(['name' => 'EditElsewhere', '--panel' => 'makers', '--resource' => 'AtelierResource', '--type' => 'edit'], ['interactive' => false]);
    $pages->setInputs(['pigments', 'hue']);
    $pages->execute(['name' => 'ManagePigments', '--panel' => 'makers', '--resource' => 'AtelierResource', '--type' => 'managerelated']);
    file_put_contents($this::makerProject() . '/phpstan.neon', "parameters:\n    level: max\n    tmpDir: " . $this::makerProject() . "/phpstan\n    paths:\n        - {$source}\n");

    $phpstan = new Process([PHP_BINARY, dirname(__DIR__, 4) . '/vendor/bin/phpstan', 'analyse', '--no-progress', '--memory-limit=2G', '--configuration=' . $this::makerProject() . '/phpstan.neon'], dirname(__DIR__, 4), timeout: 240);
    $phpstan->run();

    expect($phpstan->getOutput() . $phpstan->getErrorOutput())->toContain('[OK] No errors')
        ->and($phpstan->getExitCode())->toBe(0);
});

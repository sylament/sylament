<?php

declare(strict_types=1);

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Commands\MakePageCommand;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->source = $this->mapMakerNamespace();
    $this->templates = $this::makerProject() . '/templates';
    $this->tester = fn() => $this->makerTester(new MakePageCommand($this::getContainer()->get(PanelRegistry::class), $this::getContainer()->get(ManagerRegistry::class), $this->templates));
    $this->resourceMaker = fn() => $this->registeredMakerTester('make:sylament-resource')->execute([
        'model' => 'Atelier',
        '--model-namespace' => 'Sylament\Tests\Fixtures\Entity',
        '--panel' => 'makers',
    ], ['interactive' => false]);
});

it("writes a custom page where the panel discovers pages, with a template named after its namespace under the templates directory, and prints no reminder", function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'Settings', '--panel' => 'makers'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Makers/Pages/Settings.php"))->toContain(
        'namespace App\Sylament\Makers\Pages;',
        '#[AsLiveComponent]',
        'final class Settings extends Page',
        "protected string \$template = 'sylament/makers/pages/settings.html.twig';",
    )
        ->and((string) file_get_contents("{$this->templates}/sylament/makers/pages/settings.html.twig"))->toContain("{% extends '@SylamentPanels/partials/Page/index.html.twig' %}", '{% block page_content %}')
        ->and($tester->getDisplay())->toContain('Sylament page [App\Sylament\Makers\Pages\Settings] created successfully.')
        ->not->toContain('Make sure to register');
});

it('writes a template that fills only blocks the panel page partial declares, since Twig ignores any other', function (): void {
    ($this->tester)()->execute(['name' => 'Settings', '--panel' => 'makers'], ['interactive' => false]);
    $twig = $this::getContainer()->get('twig');
    $this::getContainer()->get('twig.loader.native_filesystem')->addPath($this->templates);

    $parent = $twig->load('@SylamentPanels/partials/Page/index.html.twig')->getBlockNames();

    expect(array_diff($twig->load('sylament/makers/pages/settings.html.twig')->getBlockNames(), $parent))->toBe([])
        ->and($parent)->toContain('page_content');
});

it("goes in the panel's convention, with the reminder, when the panel discovers no pages, and never under components", function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'Settings', '--panel' => 'pages'], ['interactive' => false]);

    expect("{$this->source}/Sylament/Pages/Pages/Settings.php")->toBeFile()
        ->and("{$this->templates}/sylament/pages/pages/settings.html.twig")->toBeFile()
        ->and($tester->getDisplay())->toContain('Make sure to register the page with [pages()] or discover it with [discoverPages()] in the panel service provider.');
});

it('refuses a name that is no class name, and an existing page unless --force, before it writes', function (): void {
    $tester = ($this->tester)();

    expect(fn() => $tester->execute(['name' => 'Not A Name', '--panel' => 'makers'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'The page name must be a class name, such as "Settings".')
        ->and(fn() => $tester->execute(['name' => "Settings\n", '--panel' => 'makers'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'The page name must be a class name, such as "Settings".');

    $tester->execute(['name' => 'Settings', '--panel' => 'makers'], ['interactive' => false]);

    expect(fn() => $tester->execute(['name' => 'Settings', '--panel' => 'makers'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, "{$this->source}/Sylament/Makers/Pages/Settings.php, {$this->templates}/sylament/makers/pages/settings.html.twig already exist: run the command again with --force to overwrite them.");

    $tester->execute(['name' => 'Settings', '--panel' => 'makers', '--force' => true], ['interactive' => false]);
});

it("writes a custom page of a resource beside the resource's pages, reading its record, and prints Filament's reminder to register it", function (): void {
    ($this->resourceMaker)();
    $tester = ($this->tester)();

    $tester->execute(['name' => 'Preview', '--panel' => 'makers', '--resource' => 'Atelier'], ['interactive' => false]);

    $page = (string) file_get_contents("{$this->source}/Sylament/Makers/Resources/Ateliers/Pages/Preview.php");

    expect($page)->toContain('namespace App\Sylament\Makers\Resources\Ateliers\Pages;', 'extends Page', 'use InteractsWithRecord;', 'protected static string $resource = AtelierResource::class;', '$this->mountRecord($record, $parentRecords);')
        ->and("{$this->templates}/sylament/makers/resources/ateliers/pages/preview.html.twig")->toBeFile()
        ->and($tester->getDisplay())->toContain('Make sure to register the page in [App\Sylament\Makers\Resources\Ateliers\AtelierResource::getPages()].');
});

it('writes the create, edit and manage-related-records pages of a resource for the types Filament names', function (string $type, string $name, array $input, array $contains): void {
    ($this->resourceMaker)();
    $tester = ($this->tester)();
    $tester->setInputs($input);

    $tester->execute(['name' => $name, '--panel' => 'makers', '--resource' => 'AtelierResource', '--type' => $type]);

    expect((string) file_get_contents("{$this->source}/Sylament/Makers/Resources/Ateliers/Pages/{$name}.php"))->toContain('#[AsLiveComponent]', 'protected static string $resource = AtelierResource::class;', ...$contains);
})->with([
    'create' => ['create', 'CreateTwice', [], ['extends CreateRecord']],
    'createrecord' => ['createrecord', 'CreateAgain', [], ['extends CreateRecord']],
    'edit' => ['edit', 'EditTwice', [], ['extends EditRecord', 'DeleteAction::make()']],
    'managerelated' => ['managerelated', 'ManageApprentices', ['apprentices', 'id'], ['extends ManageRelatedRecords', "protected static string \$relationship = 'apprentices';", "->recordTitleAttribute('id')", 'AssociateAction::make()']],
    'relationship' => ['relationship', 'ManagePigments', ['pigments', 'hue'], ['extends ManageRelatedRecords', 'AttachAction::make()']],
]);

it('writes the pages that read no mapping without DoctrineBundle, and refuses a related-records page naming the package to install', function (): void {
    ($this->resourceMaker)();
    $tester = $this->makerTester(new MakePageCommand($this::getContainer()->get(PanelRegistry::class), null, $this->templates));

    $tester->execute(['name' => 'Preview', '--panel' => 'makers', '--resource' => 'Atelier'], ['interactive' => false]);
    $tester->execute(['name' => 'EditTwice', '--panel' => 'makers', '--resource' => 'Atelier', '--type' => 'edit'], ['interactive' => false]);

    $tester->setInputs(['apprentices', 'id']);

    expect("{$this->source}/Sylament/Makers/Resources/Ateliers/Pages/Preview.php")->toBeFile()
        ->and("{$this->source}/Sylament/Makers/Resources/Ateliers/Pages/EditTwice.php")->toBeFile()
        ->and(fn() => $tester->execute(['name' => 'ManageApprentices', '--panel' => 'makers', '--resource' => 'Atelier', '--type' => 'managerelated']))
        ->toThrow(RuntimeCommandException::class, 'doctrine/doctrine-bundle')
        ->and("{$this->source}/Sylament/Makers/Resources/Ateliers/Pages/ManageApprentices.php")->not->toBeFile();
});

it('refuses a related-records page whose title attribute the related entity maps no field for', function (): void {
    ($this->resourceMaker)();
    $tester = ($this->tester)();
    $tester->setInputs(['apprentices', "id') . phpinfo() . ('"]);

    expect(fn() => $tester->execute(['name' => 'ManageApprentices', '--panel' => 'makers', '--resource' => 'AtelierResource', '--type' => 'managerelated']))
        ->toThrow(RuntimeCommandException::class, 'maps no "id\') . phpinfo() . (\'" field.')
        ->and("{$this->source}/Sylament/Makers/Resources/Ateliers/Pages/ManageApprentices.php")->not->toBeFile();
});

it('asks for the resource and its page type when it is given none, and not for a panel beside only one', function (): void {
    ($this->resourceMaker)();
    $tester = ($this->tester)();
    $tester->setInputs(['yes', 'AtelierResource', 'edit']);

    $tester->execute(['name' => 'EditInPlace', '--panel' => 'makers']);

    expect("{$this->source}/Sylament/Makers/Resources/Ateliers/Pages/EditInPlace.php")->toBeFile()
        ->and($tester->getDisplay())->toContain('Would you like to create this page in a resource?', 'Which type of resource page would you like to create?');
});

it('refuses a view page, an unknown type, and a resource page type or resource namespace without a resource', function (array $input, string $message): void {
    ($this->resourceMaker)();
    $tester = ($this->tester)();

    expect(fn() => $tester->execute(['name' => 'Anything', '--panel' => 'makers', ...$input], ['interactive' => false]))->toThrow(RuntimeCommandException::class, $message);
})->with([
    'a view page' => [['--resource' => 'AtelierResource', '--type' => 'view'], 'A view page is not supported yet: Sylament has no ViewRecord page.'],
    'an unknown type' => [['--resource' => 'AtelierResource', '--type' => 'wizard'], 'Unknown page type "wizard": the types are custom, create, edit and managerelated.'],
    'a create page of no resource' => [['--type' => 'create'], 'A create page belongs to a resource: pass --resource.'],
    'a resource namespace of no resource' => [['--resource-namespace' => 'App\\Sylament\\Resources'], '--resource-namespace narrows the search for a resource: pass --resource.'],
]);

it('writes the page class and the template that the pages page shows', function (): void {
    $default = new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            return $panel
                ->id('admin')
                ->default();
        }
    };
    $tester = $this->makerTester(new MakePageCommand(new PanelRegistry([$default]), $this::getContainer()->get(ManagerRegistry::class), $this->templates));

    $tester->execute(['name' => 'Reports'], ['interactive' => false]);

    $page = DocumentationFiles::repositoryRoot() . '/docs/public/panels/pages';

    expect(file_get_contents("{$page}/reports.php"))->toBe(file_get_contents("{$this->source}/Sylament/Pages/Reports.php") . "\nreturn Reports::class;\n")
        ->and(file_get_contents("{$page}/reports-template.html.twig"))->toBe(file_get_contents("{$this->templates}/sylament/pages/reports.html.twig"));
});

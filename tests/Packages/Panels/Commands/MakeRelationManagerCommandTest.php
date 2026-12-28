<?php

declare(strict_types=1);

use Sylament\Panels\Commands\MakeRelationManagerCommand;
use Sylament\Panels\Commands\MakeResourceCommand;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Sylament\Tests\Fixtures\Entity\Atelier;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->mapMakerNamespace();
    $this->registeredMakerTester('make:sylament-resource')->execute([
        'model' => 'Atelier',
        '--model-namespace' => 'Sylament\Tests\Fixtures\Entity',
        '--panel' => 'makers',
        '--record-title-attribute' => 'name',
    ], ['interactive' => false]);
    $this->managers = $this::makerProject() . '/src/Sylament/Makers/Resources/Ateliers/RelationManagers';
    $this->run = function (string $relationship, string $title, array $input = [], string $resource = 'AtelierResource') {
        $tester = $this->registeredMakerTester('make:sylament-relation-manager');
        $tester->execute([
            'resource' => $resource,
            'relationship' => $relationship,
            'recordTitleAttribute' => $title,
            '--panel' => 'makers',
            ...$input,
        ], ['interactive' => false]);

        return $tester;
    };
});

it('associates the records of a one-to-many association, as Doctrine maps it, beside the resource, and tells how to register it', function (): void {
    $tester = ($this->run)('apprentices', 'id');

    expect((string) file_get_contents("{$this->managers}/ApprenticesRelationManager.php"))->toContain(
        'namespace App\Sylament\Makers\Resources\Ateliers\RelationManagers;',
        '#[AsLiveComponent]',
        'final class ApprenticesRelationManager extends RelationManager',
        "protected static string \$relationship = 'apprentices';",
        "->recordTitleAttribute('id')",
        'AssociateAction::make()',
        'DissociateAction::make()',
        'DissociateBulkAction::make()',
        'CreateAction::make()',
        'DeleteAction::make()',
    )
        ->and($tester->getDisplay())->toContain(
            '"apprentices" is a one-to-many association, so it associates and dissociates records.',
            'Sylament relation manager [App\Sylament\Makers\Resources\Ateliers\RelationManagers\ApprenticesRelationManager] created successfully.',
            'Make sure to register the relation in [App\Sylament\Makers\Resources\Ateliers\AtelierResource::getRelations()].',
        );
});

it('attaches the records of a many-to-many association, and notes the adder and remover its owner lacks', function (): void {
    $tester = ($this->run)('pigments', 'hue');

    expect((string) file_get_contents("{$this->managers}/PigmentsRelationManager.php"))->toContain('AttachAction::make()', 'DetachAction::make()', 'DetachBulkAction::make()')
        ->not->toContain('AssociateAction')
        ->and(preg_replace('/\s*\n\s*(?:!\s*)?/', ' ', $tester->getDisplay()))->toContain('"pigments" is a many-to-many association, so it attaches and detaches records.', Atelier::class . ' has no addPigment() and no removePigment()');
});

it('takes --attach or --associate over the mapping, and refuses both', function (): void {
    ($this->run)('apprentices', 'id', ['--attach' => true]);

    expect((string) file_get_contents("{$this->managers}/ApprenticesRelationManager.php"))->toContain('AttachAction::make()')
        ->and(fn() => ($this->run)('apprentices', 'id', ['--attach' => true, '--associate' => true]))->toThrow(RuntimeCommandException::class, 'Pass --attach or --associate, not both.');
});

it("generates the form and the table from the related entity's mapping, leaving out the association back to the owner", function (): void {
    ($this->run)('apprentices', 'id', ['--generate' => true]);

    $manager = (string) file_get_contents("{$this->managers}/ApprenticesRelationManager.php");

    expect($manager)->toContain("Select::make('commission')", "TextColumn::make('quote.note')")
        ->not->toContain("Select::make('atelier')", "TextInput::make('id')");
});

it('takes the title attribute from the option before the argument, and a blank option leaves the argument', function (): void {
    ($this->run)('plaques', 'locale', ['--record-title-attribute' => 'inscription']);

    expect((string) file_get_contents("{$this->managers}/PlaquesRelationManager.php"))->toContain("->recordTitleAttribute('inscription')")->not->toContain("->recordTitleAttribute('locale')");

    unlink("{$this->managers}/PlaquesRelationManager.php");
    ($this->run)('plaques', 'inscription', ['--record-title-attribute' => '']);

    expect((string) file_get_contents("{$this->managers}/PlaquesRelationManager.php"))->toContain("->recordTitleAttribute('inscription')");
});

it('takes the title attribute from the option in place of the argument', function (): void {
    $this->registeredMakerTester('make:sylament-relation-manager')->execute(['resource' => 'AtelierResource', 'relationship' => 'plaques', '--record-title-attribute' => 'inscription', '--panel' => 'makers'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->managers}/PlaquesRelationManager.php"))->toContain("->recordTitleAttribute('inscription')");
});

it('refuses an association that is not to-many, a resource the panel does not know and an existing manager, before it writes', function (): void {
    expect(fn() => ($this->run)('lease', 'id'))->toThrow(RuntimeCommandException::class, Atelier::class . ' maps no to-many association "lease"; its to-many associations are: easels, apprentices, pigments, plaques, stocks.')
        ->and(fn() => ($this->run)('apprentices', 'id', resource: 'GhostResource'))->toThrow(RuntimeCommandException::class, 'No resource "GhostResource" was found for the "makers" panel')
        ->and($this::makerProject() . '/src/Sylament/Makers/Resources/Ateliers/RelationManagers')->not->toBeDirectory();

    ($this->run)('apprentices', 'id');

    expect(fn() => ($this->run)('apprentices', 'id'))->toThrow(RuntimeCommandException::class, "{$this->managers}/ApprenticesRelationManager.php already exists: run the command again with --force to overwrite it.");

    ($this->run)('apprentices', 'id', ['--force' => true]);
});

it('asks for the title attribute when it is given neither as an argument nor as an option', function (): void {
    $tester = $this->registeredMakerTester('make:sylament-relation-manager');
    $tester->setInputs(['hue']);

    $tester->execute(['resource' => 'AtelierResource', 'relationship' => 'pigments', '--panel' => 'makers']);

    expect((string) file_get_contents("{$this->managers}/PigmentsRelationManager.php"))->toContain("->recordTitleAttribute('hue')");
});

it('refuses to run without DoctrineBundle, naming the package to install, before it writes', function (): void {
    $tester = $this->makerTester(new MakeRelationManagerCommand($this::getContainer()->get(PanelRegistry::class), null));

    expect(fn() => $tester->execute(['resource' => 'AtelierResource', 'relationship' => 'apprentices', 'recordTitleAttribute' => 'id', '--panel' => 'makers'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, 'doctrine/doctrine-bundle')
        ->and("{$this->managers}/ApprenticesRelationManager.php")->not->toBeFile();
});

it("refuses a title attribute the related entity maps no field for, before it writes, since it goes into PHP string literals", function (string $title): void {
    expect(fn() => ($this->run)('apprentices', $title))->toThrow(RuntimeCommandException::class, 'maps no "' . $title . '" field.')
        ->and("{$this->managers}/ApprenticesRelationManager.php")->not->toBeFile();
})->with([
    'a field the entity lacks' => ['nickname'],
    'an association' => ['commission'],
    'a name that closes the string literal' => ["id') . phpinfo() . ('"],
]);

it('writes the relation manager the relation managers page shows for the tags of a blog post', function (): void {
    $panels = $this::panelRegistryOf(Panel::make()->id('admin'));
    $doctrine = $this->mapDocsBlogEntities();
    $this->makerTester(new MakeResourceCommand($panels, $doctrine))->execute(['model' => 'Post', '--generate' => true, '--record-title-attribute' => 'title'], ['interactive' => false]);

    $this->makerTester(new MakeRelationManagerCommand($panels, $doctrine))->execute(['resource' => 'PostResource', 'relationship' => 'tags', 'recordTitleAttribute' => 'name', '--attach' => true], ['interactive' => false]);

    $written = $this::makerProject() . '/src/Sylament/Resources/Posts/RelationManagers/TagsRelationManager.php';
    $docs = DocumentationFiles::repositoryRoot() . '/docs/public/panels/relation-managers/tags-relation-manager.php';

    expect(file_get_contents($docs))->toBe(file_get_contents($written) . "\nreturn TagsRelationManager::class;\n");
});

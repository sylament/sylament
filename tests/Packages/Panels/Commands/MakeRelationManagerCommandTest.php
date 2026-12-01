<?php

declare(strict_types=1);

use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->mapMakerNamespace();
    $this->registeredMakerTester('make:sylament-resource')->execute([
        'model' => 'Atelier',
        '--model-namespace' => 'Sylament\Tests\Fixtures\Entity',
        '--panel' => 'makers',
        '--record-title-attribute' => 'name',
    ], ['interactive' => false]);
    $this->managers = static::makerProject() . '/src/Sylament/Makers/Resources/Ateliers/RelationManagers';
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
        ->and(preg_replace('/\s*\n\s*(?:!\s*)?/', ' ', $tester->getDisplay()))->toContain('"pigments" is a many-to-many association, so it attaches and detaches records.', 'Sylament\Tests\Fixtures\Entity\Atelier has no addPigment() and no removePigment()');
});

it('takes --attach or --associate over the mapping, and refuses both', function (): void {
    ($this->run)('apprentices', 'id', ['--attach' => true]);

    expect((string) file_get_contents("{$this->managers}/ApprenticesRelationManager.php"))->toContain('AttachAction::make()')
        ->and(fn () => ($this->run)('apprentices', 'id', ['--attach' => true, '--associate' => true]))->toThrow(RuntimeCommandException::class, 'Pass --attach or --associate, not both.');
});

it("generates the form and the table from the related entity's mapping, leaving out the association back to the owner", function (): void {
    ($this->run)('apprentices', 'id', ['--generate' => true]);

    $manager = (string) file_get_contents("{$this->managers}/ApprenticesRelationManager.php");

    expect($manager)->toContain("Select::make('commission')", "TextColumn::make('quote.note')")
        ->not->toContain("Select::make('atelier')", "TextInput::make('id')");
});

it('takes the title attribute from the option in place of the argument', function (): void {
    $this->registeredMakerTester('make:sylament-relation-manager')->execute(['resource' => 'AtelierResource', 'relationship' => 'plaques', '--record-title-attribute' => 'label', '--panel' => 'makers'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->managers}/PlaquesRelationManager.php"))->toContain("->recordTitleAttribute('label')");
});

it('refuses an association that is not to-many, a resource the panel does not know and an existing manager, before it writes', function (): void {
    expect(fn () => ($this->run)('lease', 'id'))->toThrow(RuntimeCommandException::class, 'Sylament\Tests\Fixtures\Entity\Atelier maps no to-many association "lease"; its to-many associations are: easels, apprentices, pigments, plaques, stocks.')
        ->and(fn () => ($this->run)('apprentices', 'id', resource: 'GhostResource'))->toThrow(RuntimeCommandException::class, 'No resource "GhostResource" was found for the "makers" panel')
        ->and(static::makerProject() . '/src/Sylament/Makers/Resources/Ateliers/RelationManagers')->not->toBeDirectory();

    ($this->run)('apprentices', 'id');

    expect(fn () => ($this->run)('apprentices', 'id'))->toThrow(RuntimeCommandException::class, "{$this->managers}/ApprenticesRelationManager.php already exists: run the command again with --force to overwrite it.");

    ($this->run)('apprentices', 'id', ['--force' => true]);
});

it('asks for the title attribute when it is given neither as an argument nor as an option', function (): void {
    $tester = $this->registeredMakerTester('make:sylament-relation-manager');
    $tester->setInputs(['hue']);

    $tester->execute(['resource' => 'AtelierResource', 'relationship' => 'pigments', '--panel' => 'makers']);

    expect((string) file_get_contents("{$this->managers}/PigmentsRelationManager.php"))->toContain("->recordTitleAttribute('hue')");
});

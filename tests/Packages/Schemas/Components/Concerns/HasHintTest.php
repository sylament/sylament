<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Forms\HintActionForm;
use Sylament\Tests\Fixtures\Forms\RepeatedHintActionForm;
use Sylament\Tests\Fixtures\Forms\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

use function Symfony\Component\Translation\t;

describe('hint', function (): void {
    it('shows its text, colored, its icon with its tooltip, and its actions beside the label', function (): void {
        $render = $this->renderSchemaComponent(TextInput::make('password')
            ->hint('Forgotten?')
            ->hintColor('danger')
            ->hintIcon('support:star', tooltip: 'Kept private')
            ->hintActions([Action::make('reset'), static fn(): null => null, Action::make('show')]));

        expect($render)
            ->toContainElement(Selectors::LABEL_ROW . ' ' . SchemasSelectors::TEXT . SupportSelectors::color('danger'), 'Forgotten?')
            ->toContainElement(Selectors::LABEL_ROW . ' svg' . SchemasSelectors::ICON . SupportSelectors::color('danger') . '[title="Kept private"]', 'Star')
            ->toContainButtons(Selectors::LABEL_ROW . ' button', ['Reset', 'Show'])
            ->and($render->filter(Selectors::LABEL_ROW)->text())->toBe('Password Forgotten? Star Reset Show');
    });

    it('shows each part only when it is set', function (): void {
        expect($this->renderSchemaComponent(TextInput::make('password')->hintIcon('support:star')))
            ->toContainElement(Selectors::LABEL_ROW . ' svg' . SchemasSelectors::ICON, 'Star')
            ->not->toContainElement(SchemasSelectors::TEXT)
            ->and($this->renderSchemaComponent(TextInput::make('password')->hint('Forgotten?')))
            ->toContainElement(Selectors::LABEL_ROW . ' ' . SchemasSelectors::TEXT, 'Forgotten?')
            ->not->toContainElement('svg');
    });

    it('shows its hint whether its label is hidden or absent', function (): void {
        expect($this->renderSchemaComponent(TextInput::make('password')->hiddenLabel()->hint('Forgotten?')))
            ->toContainElement(Selectors::LABEL_ROW . ' ' . SchemasSelectors::TEXT, 'Forgotten?')
            ->and($this->renderSchemaComponent(TextInput::make('password')->name(null)->hint('Forgotten?')))
            ->toContainElement(Selectors::LABEL_ROW . ' ' . SchemasSelectors::TEXT, 'Forgotten?');
    });

    it('shows on a cloned component what the clone was given, leaving the original its own', function (): void {
        $field = TextInput::make('first')->hint('Original');
        $clone = $field->getClone()->name('second')->statePath('second')->hint('Cloned')->hintIcon('support:star');

        $render = $this->renderSchemaComponent(Group::make([$field, $clone]));

        expect($render->filter(Selectors::LABEL_ROW)->each(static fn($row): string => $row->text()))
            ->toBe(['First Original', 'Second Cloned Star']);
    });

    it('draws its text and its icon without reading the record around the field', function (): void {
        $reads = 0;
        $field = TextInput::make('password')->hint('Forgotten?')->hintColor('danger')->hintIcon('support:star', tooltip: 'Kept private');
        Section::make()->components([$field])->record(function () use (&$reads): Product {
            $reads++;

            return new Product(name: 'Rake');
        })->container(Schema::make())->getChildSchema()->getComponents();

        [$text, $icon] = $field->getChildSchema(TextInput::AFTER_LABEL_SCHEMA_KEY)->getComponents();

        expect([$text->getContent(), $text->getColor()])->toBe(['Forgotten?', 'danger'])
            ->and([$icon->getIcon(), $icon->getTooltip(), $icon->getColor()])->toBe(['support:star', 'Kept private', 'danger'])
            ->and($reads)->toBe(0);
    });

    it('runs a hint action when it is clicked', function (): void {
        $this->createLiveComponent(HintActionForm::class)
            ->assertFormSet(['code' => null])
            ->callAction(TestAction::make('suggest')->schemaComponent('code'))
            ->assertFormSet(['code' => 'X9']);
    });
});

it('translates a hint and its icon tooltip given as messages', function (): void {
    expect($this->renderSchemaComponent(TextInput::make('password')->hint(t('field.hint', [], 'fixtures-forms'))->hintIcon('support:star', tooltip: t('field.hint_tooltip', [], 'fixtures-forms'))))
        ->toContainElement(Selectors::LABEL_ROW . ' ' . SchemasSelectors::TEXT, 'Forgotten? (translated)')
        ->toContainElement(Selectors::LABEL_ROW . ' svg' . SchemasSelectors::ICON . '[title="Kept private (translated)"]', 'Star');
});

describe('a hint action the items of a repeater share', function (): void {
    it('runs on the item it was opened on', function (bool $fromClosure): void {
        $this->createLiveComponent(RepeatedHintActionForm::class, ['data' => ['rows' => ['a' => ['label' => 'Ada'], 'b' => ['label' => 'Grace']]], 'fromClosure' => $fromClosure])
            ->mountAction(TestAction::make('record')->schemaComponent('rows.a.label'))
            ->callMountedAction();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['Ada']);
    })->with(['held by the field' => [false], 'returned by a closure' => [true]]);
});

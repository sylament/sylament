<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\FusedGroup;
use Sylament\Forms\Components\KeyValue;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TagsInput;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\Toggle;
use Sylament\Forms\Components\ToggleButtons;
use Sylament\Forms\Components\ViewField;
use Sylament\Support\Enums\VerticalAlignment;
use Sylament\Tests\Fixtures\Forms\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;

describe('label', function (): void {
    it('labels the control it wraps, out of view only when hidden, and renders no label for a field with none', function (): void {
        expect($this->renderSchemaComponent(TextInput::make('email')))
            ->toContainElement(Selectors::LABEL_COLUMN . ' label[for="schema.email"]' . ':not(' . SupportSelectors::SCREEN_READER_ONLY . ')', 'Email')
            ->toContainElement('input[id="schema.email"]')
            ->and($this->renderSchemaComponent(TextInput::make('email')->hiddenLabel()))
            ->toContainElement(Selectors::HIDDEN_LABEL . '[for="schema.email"]', 'Email')
            ->not->toContainElement(Selectors::LABEL_COLUMN)
            ->and($this->renderSchemaComponent(TextInput::make('email')->name(null)))
            ->toContainElement('input[id="schema.email"]')
            ->not->toContainElement('label');
    });

    it('renders a label prefix and suffix inside the label, marking it as holding an inline control', function (): void {
        $field = static fn(string $prefix, string $suffix): ViewField => ViewField::make('agree')
            ->template('@Fixtures/forms/FieldWrapperTag.html.twig')
            ->templateData(['heading' => false, 'prefix' => $prefix, 'suffix' => $suffix]);

        expect($this->renderSchemaComponent($field('Before', 'After')))
            ->toContainElement('label.sy-fo-field-label-inline-control[for="schema.agree"]', 'Before Agree After')
            ->and($this->renderSchemaComponent($field('', '')))
            ->toContainElement('label[for="schema.agree"]:not(.sy-fo-field-label-inline-control)', 'Agree');
    });
});

describe('inline label', function (): void {
    it('keeps the label column beside the field, empty for a label hidden from view', function (): void {
        expect($this->renderSchemaComponent(TextInput::make('email')->inlineLabel()))
            ->toContainElement(Selectors::INLINE_LABEL . ' ' . Selectors::LABEL_COLUMN . ' label[for="schema.email"]', 'Email')
            ->and($this->renderSchemaComponent(TextInput::make('email')->hiddenLabel()->inlineLabel()))
            ->toContainElement(Selectors::INLINE_LABEL . ' ' . Selectors::LABEL_COLUMN)
            ->toContainElement(Selectors::HIDDEN_LABEL . '[for="schema.email"]', 'Email')
            ->and($this->renderSchemaComponent(TextInput::make('email')))
            ->not->toContainElement(Selectors::INLINE_LABEL)
            ->not->toContainElement('[class*="sy-vertical-align-"]');
    });

    it('aligns the label column of a field to the middle or the top of it, and marks the wrapper for its own styles', function (Closure $field, string $wrapper, string $alignment): void {
        expect($this->renderSchemaComponent($field()->inlineLabel()))
            ->toContainElement($wrapper . Selectors::INLINE_LABEL . ' > ' . Selectors::LABEL_COLUMN . '.sy-vertical-align-' . $alignment);
    })->with([
        'text input' => [fn(): TextInput => TextInput::make('name'), '', 'center'],
        'date-time picker' => [fn(): DateTimePicker => DateTimePicker::make('startsAt'), '', 'center'],
        'checkbox' => [fn(): Checkbox => Checkbox::make('terms'), '', 'center'],
        'toggle' => [fn(): Toggle => Toggle::make('notify'), '.sy-fo-toggle-wrp', 'start'],
        'select' => [fn(): Select => Select::make('size')->options(['s' => 'Small']), '.sy-fo-select-wrp', 'start'],
        'tags input' => [fn(): TagsInput => TagsInput::make('tags'), '.sy-fo-tags-input-wrp', 'start'],
        'textarea' => [fn(): Textarea => Textarea::make('bio'), '.sy-fo-textarea-wrp', 'start'],
        'key-value' => [fn(): KeyValue => KeyValue::make('meta'), '.sy-fo-key-value-wrp', 'start'],
        'toggle buttons' => [fn(): ToggleButtons => ToggleButtons::make('status')->options(['a' => 'A']), '.sy-fo-toggle-buttons-wrp', 'start'],
        'grouped toggle buttons' => [fn(): ToggleButtons => ToggleButtons::make('status')->options(['a' => 'A'])->grouped(), '.sy-fo-toggle-buttons-wrp', 'start'],
    ]);
});

describe('inlineLabelVerticalAlignment', function (): void {
    it("takes support's enum as well as its value, and aligns to the top when given none", function (?VerticalAlignment $alignment, string $class): void {
        $field = ViewField::make('agree')
            ->template('@Fixtures/forms/AlignedFieldWrapperTag.html.twig')
            ->templateData(['alignment' => $alignment])
            ->inlineLabel();

        expect($this->renderSchemaComponent($field))->toContainElement(Selectors::LABEL_COLUMN . '.' . $class, 'Agree');
    })->with([
        'the enum' => [VerticalAlignment::Center, 'sy-vertical-align-center'],
        'null' => [null, 'sy-vertical-align-start'],
    ]);
});

describe('labelAsHeading', function (): void {
    it('renders the label as a heading its control can point at, in view and out of it', function (): void {
        $field = static fn(): ViewField => ViewField::make('agree')
            ->template('@Fixtures/forms/FieldWrapperTag.html.twig')
            ->templateData(['heading' => true, 'prefix' => '', 'suffix' => '']);

        expect($this->renderSchemaComponent($field()))
            ->toContainElement(Selectors::LABEL_HEADING . '[id="schema.agree-label"]' . ':not(' . SupportSelectors::SCREEN_READER_ONLY . ')', 'Agree')
            ->not->toContainElement('label')
            ->and($this->renderSchemaComponent($field()->hiddenLabel()))
            ->toContainElement(Selectors::LABEL_HEADING . SupportSelectors::SCREEN_READER_ONLY . '[id="schema.agree-label"]', 'Agree')
            ->not->toContainElement('label');
    });

    it('gives the heading of a field with no id no id of its own', function (): void {
        expect($this->renderSchemaComponent(FusedGroup::make([TextInput::make('first')])->label('Name')))
            ->toContainElement(Selectors::LABEL_HEADING, 'Name')
            ->not->toContainElement('[id$="-label"]');
    });
});

it('marks its root as the target a validation error scrolls to', function (): void {
    expect($this->renderSchemaComponent(TextInput::make('first')))
        ->toContainElement(Selectors::FIELD_WRAPPER . ' input[name="first"]');
});

it("renders an application's override of its label region around the shipped label", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    $render = $this->renderSchemaComponent(TextInput::make('email'));

    expect($render)->toContainElement(Selectors::LABEL_COLUMN . ' label[for="schema.email"]', 'Email')
        ->toContainElement(Selectors::FIELD_WRAPPER . ' a.fixture-label-help', 'Help with Email')
        ->and($render->filter('label[for="schema.email"], a.fixture-label-help, input[id="schema.email"]')->each(static fn(Crawler $element): string => $element->nodeName()))->toBe(['label', 'a', 'input']);
});

it("forwards the caller's class to its root beside its own", function (): void {
    $root = $this->renderSchemaComponent(ViewField::make('agree')->template('@Fixtures/forms/ClassedFieldWrapperTag.html.twig'))->filter(Selectors::FIELD_WRAPPER);

    expect($root)->toHaveCount(1)
        ->and($root->attr('class'))->toContain('caller-class')
        ->and($root->attr('class'))->toContain('sy-fo-field');
});

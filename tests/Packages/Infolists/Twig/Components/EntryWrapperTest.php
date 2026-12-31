<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Infolists\Components\ViewEntry;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Error\RuntimeError;

beforeEach(function (): void {
    $this->entry = static fn(): ViewEntry => ViewEntry::make('title')->state('Dune')->template('@Fixtures/infolists/plain.html.twig');
});

describe('label', function (): void {
    it('names what the entry shows, out of view when hidden, and then without a column of its own', function (): void {
        expect($this->renderEntry(($this->entry)()))
            ->toContainElement(Selectors::LABEL . ':not(' . SupportSelectors::SCREEN_READER_ONLY . ')', 'Title')
            ->and($this->renderEntry(($this->entry)()->hiddenLabel()))
            ->toContainElement(Selectors::HIDDEN_LABEL, 'Title')
            ->not->toContainElement(Selectors::LABEL_COLUMN);
    });

    it('stands beside the content when inline, for the entry or the section around it, its column kept for a hidden one', function (): void {
        expect($this->renderEntry(($this->entry)()->inlineLabel()))
            ->toContainElement(Selectors::INLINE_LABEL . ' ' . Selectors::LABEL, 'Title')
            ->and($this->renderEntry(($this->entry)()->inlineLabel()->hiddenLabel()))
            ->toContainElement(Selectors::INLINE_LABEL . ' ' . Selectors::LABEL_COLUMN, '')
            ->toContainElement(Selectors::HIDDEN_LABEL, 'Title')
            ->and($this->renderSchemaComponent(Section::make()->inlineLabel()->components([($this->entry)()])))
            ->toContainElement(Selectors::INLINE_LABEL . ' ' . Selectors::LABEL, 'Title')
            ->and($this->renderEntry(($this->entry)()))
            ->not->toContainElement(Selectors::INLINE_LABEL);
    });
});

describe('slots', function (): void {
    it('stand around the label and the content, with the hint after the label and the helper text below the content', function (): void {
        $render = $this->renderEntry(($this->entry)()
            ->aboveLabel('Above label')
            ->belowLabel(Text::make('Below label'))
            ->beforeLabel('Before label')
            ->hint('First edition')
            ->aboveContent('Above content')
            ->beforeContent('Before content')
            ->afterContent('After content')
            ->helperText('As printed on the cover.'));

        expect($render->filter(Selectors::LABEL_COLUMN)->text())->toBe('Above label Before label Title First edition Below label')
            ->and($render->filter(Selectors::CONTENT_COLUMN)->text())->toBe('Above content Before content Dune After content As printed on the cover.')
            ->and($render)->toContainElement(Selectors::CONTENT, 'Dune');
    });

    it('keep the label column beside a hidden label for a hint or a hint action that is shown', function (): void {
        expect($this->renderEntry(($this->entry)()->hiddenLabel()->hint('First edition')))
            ->toContainElement(Selectors::LABEL_COLUMN, 'First edition')
            ->and($this->renderEntry(($this->entry)()->hiddenLabel()->hintAction(Action::make('compare'))))
            ->toContainElement(Selectors::LABEL_COLUMN . ' ' . ActionsSelectors::trigger('compare'), 'Compare');
    });

    it('leave no label column beside a hidden label, and no text, when none of them shows anything', function (Closure $configure): void {
        expect($this->renderEntry($configure(($this->entry)()->hiddenLabel())))
            ->toContainElement(Selectors::CONTENT, 'Dune')
            ->not->toContainElement(Selectors::LABEL_COLUMN)
            ->not->toContainElement(SchemasSelectors::TEXT);
    })->with([
        'a hint and a helper text that are blank' => [static fn(ViewEntry $entry): ViewEntry => $entry->hint(static fn(): ?string => null)->helperText(static fn(): string => ' ')],
        'a hint icon whose closure gives none' => [static fn(ViewEntry $entry): ViewEntry => $entry->hintIcon(static fn(): ?string => null)],
        'a hidden hint action' => [static fn(ViewEntry $entry): ViewEntry => $entry->hintAction(Action::make('compare')->hidden())],
        'a hidden text on each side of the label' => [static fn(ViewEntry $entry): ViewEntry => $entry
            ->aboveLabel(Text::make('Above')->hidden())
            ->beforeLabel(Text::make('Before')->hidden())
            ->afterLabel(Text::make('After')->hidden())
            ->belowLabel(Text::make('Below')->hidden())],
    ]);
});

describe('content', function (): void {
    it('is a link to its url, in a new tab when asked, and plain where the url is unsafe or blank', function (): void {
        expect($this->renderEntry(($this->entry)()->url('/books/dune')))
            ->toContainElement('a' . Selectors::content('[href="/books/dune"]:not([target])'), 'Dune')
            ->and($this->renderEntry(($this->entry)()->url('/books/dune', shouldOpenInNewTab: true)))
            ->toContainElement('a' . Selectors::content('[href="/books/dune"][target="_blank"]'), 'Dune')
            ->and($this->renderEntry(($this->entry)()->url('javascript:alert(1)')))
            ->toContainElement('div' . Selectors::content(), 'Dune')
            ->not->toContainElement('a')
            ->and($this->renderEntry(($this->entry)()->url(static fn(): ?string => null)))
            ->toContainElement('div' . Selectors::content(), 'Dune');
    });

    it('is a button that mounts its action, unless the action is hidden or disabled', function (): void {
        $entry = $this->entry;

        expect($this->renderSchemaComponent($entry()->action(Action::make('rename'))))
            ->toContainElement(ActionsSelectors::trigger('rename') . Selectors::content('[type="button"]' . ActionsSelectors::liveParameter('context', '{"schemaComponent":"schema.title"}')), 'Dune')
            ->and($this->renderSchemaComponent($entry()->action(Action::make('rename')->hidden())))
            ->toContainElement('div' . Selectors::content(), 'Dune')
            ->not->toContainElement('button')
            ->and($this->renderSchemaComponent($entry()->action(Action::make('rename')->disabled())))
            ->toContainElement('div' . Selectors::content(), 'Dune')
            ->not->toContainElement('button');
    });

    it('is the link where it has a url and an action, and the button where that url is blank', function (): void {
        expect($this->renderSchemaComponent(($this->entry)()->url('/books/dune')->action(Action::make('rename'))))
            ->toContainElement('a' . Selectors::content('[href="/books/dune"]'), 'Dune')
            ->not->toContainElement('button')
            ->and($this->renderSchemaComponent(($this->entry)()->url(static fn(): ?string => null)->action(Action::make('rename'))))
            ->toContainElement(ActionsSelectors::trigger('rename') . Selectors::content(), 'Dune');
    });

    it('is no button around the links its template draws for each value', function (): void {
        expect($this->renderSchemaComponent(($this->entry)()->url(static fn(string $state): string => "/books/{$state}")->action(Action::make('rename'))))
            ->toContainElement('div' . Selectors::content(), 'Dune')
            ->not->toContainElement('button');
    });

    it('is a link where its action has a url of its own, and the button where that url is unsafe', function (): void {
        expect($this->renderSchemaComponent(($this->entry)()->action(Action::make('open')->url('/books/dune', shouldOpenInNewTab: true))))
            ->toContainElement('a' . Selectors::content('[href="/books/dune"][target="_blank"]:not([data-action])'), 'Dune')
            ->not->toContainElement('button')
            ->and($this->renderSchemaComponent(($this->entry)()->action(Action::make('open')->url('javascript:alert(1)'))))
            ->toContainElement(ActionsSelectors::trigger('open') . Selectors::content(), 'Dune')
            ->not->toContainElement('a');
    });

    it('refuses an action that links and asks for a confirmation it can never show, but none it does not draw', function (): void {
        $action = static fn(): Action => Action::make('orders')->url('/orders')->requiresConfirmation();

        expect(fn(): Crawler => $this->renderSchemaComponent(($this->entry)()->action($action())))
            ->toThrow(RuntimeError::class, 'The action [orders] has a url(), so its requiresConfirmation() never shows')
            ->and($this->renderSchemaComponent(($this->entry)()->action($action())->url('/books/dune')))
            ->toContainElement('a' . Selectors::content('[href="/books/dune"]'), 'Dune')
            ->and($this->renderSchemaComponent(($this->entry)()->action($action()->hidden())))
            ->toContainElement('div' . Selectors::content(), 'Dune');
    });

    it('carries the click its action has in place of a mount', function (Closure $configure, string $wiring): void {
        expect($this->renderSchemaComponent(($this->entry)()->action($configure(Action::make('act')))))
            ->toContainElement('button' . Selectors::content($wiring), 'Dune')
            ->not->toContainElement(ActionsSelectors::liveParameter('action', 'mountAction'));
    })->with([
        'a method of the host' => [static fn(Action $action): Action => $action->action('refresh'), ActionsSelectors::LIVE_CLICK . ActionsSelectors::liveParameter('action', 'refresh')],
        'a browser event' => [static fn(Action $action): Action => $action->dispatchTo('Shelf', 'book-picked', ['id' => 7]), ActionsSelectors::dispatchedEvent('book-picked') . ActionsSelectors::dispatchedTo('Shelf') . '[data-sy-action-event-data=\'{"id":7}\']'],
        'a call of the modal action around it' => [static fn(Action $action): Action => $action->callParent('callMountedAction')->arguments(['step' => 2]), ActionsSelectors::LIVE_CLICK . ActionsSelectors::liveParameter('action', 'callMountedAction') . ActionsSelectors::liveParameter('arguments', '{"step":2}')],
        'closing the modal around it' => [static fn(Action $action): Action => $action->close(), ActionsSelectors::CLOSE_MARKER . SupportSelectors::MODAL_DISMISS . ':not(' . ActionsSelectors::LIVE_CLICK . ')'],
        'submitting a form' => [static fn(Action $action): Action => $action->submit('save')->formId('book'), '[type="submit"][form="book"]'],
    ]);

    it('draws a button for its action on a page without a live host', function (): void {
        expect($this->renderEntry(($this->entry)()->action(Action::make('rename'))))
            ->toContainElement(ActionsSelectors::trigger('rename') . Selectors::content(), 'Dune');
    });

    it('is aligned as the entry says', function (): void {
        expect($this->renderEntry(($this->entry)()->alignEnd()))
            ->toContainElement(Selectors::CONTENT . SupportSelectors::align('end'), 'Dune')
            ->and($this->renderEntry(($this->entry)()))
            ->toContainElement(Selectors::CONTENT . SupportSelectors::NO_ALIGN, 'Dune');
    });
});

it("puts the extra wrapper attributes and the caller's class on its root beside its own", function (): void {
    $render = $this->renderEntry(($this->entry)()
        ->template('@Fixtures/infolists/ClassedEntryWrapperTag.html.twig')
        ->extraEntryWrapperAttributes(['class' => 'first', 'data-shelf' => 'top'])
        ->extraEntryWrapperAttributes(['class' => 'second'], merge: true));

    expect($render)->toContainElement(Selectors::ENTRY . SupportSelectors::STANDALONE_ROOT . '.first.second.caller-class[data-shelf="top"]');
});

it("renders an application's override of its label and its content region around the shipped ones", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    $render = $this->renderEntry(($this->entry)());

    expect($render->filter(Selectors::LABEL . ', a.fixture-entry-help, ' . Selectors::CONTENT . ', .fixture-entry-note')->extract(['_text']))
        ->toBe(['Title', 'Help with Title', 'Dune', 'title is read-only']);
});

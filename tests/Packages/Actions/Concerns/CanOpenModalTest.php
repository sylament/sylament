<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Text;
use Sylament\Support\Enums\Alignment;
use Sylament\Support\Enums\SlideOverPosition;
use Sylament\Support\Twig\Template;
use Sylament\Tests\Fixtures\Actions\ModalChromeHost;
use Sylament\Tests\Fixtures\Actions\Selectors;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\RecordMappingHost;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

use function Sylament\Support\template;
use function Symfony\Component\Translation\t;

beforeEach(function (): void {
    $this->modal = fn(Action $action): Crawler => $this->renderTwigComponent('SylamentActions:ActionModal', ['action' => $action, 'id' => 'archive-modal'])->crawler();
});

describe('presence', function (): void {
    it('opens a modal on mount for a heading, a description, content, a content footer or modal(), running nothing yet', function (string $name): void {
        $tester = $this->createLiveComponent(ModalChromeHost::class)->mountAction($name)->assertActionMounted($name);

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN)->count())->toBe(1)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    })->with([
        'a heading' => ['headed'],
        'a description' => ['described'],
        'content' => ['contented'],
        'a content footer' => ['footed'],
        'modal()' => ['forced'],
    ]);

    it('runs a hidden modal at once whatever it has to show, unless modal(true) insists on opening it', function (): void {
        $this->createLiveComponent(ModalChromeHost::class)->mountAction('hushed')->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['hushed']);

        $tester = $this->createLiveComponent(ModalChromeHost::class)->mountAction('insisted')->assertActionMounted('insisted');

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN)->count())->toBe(1)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });
});

describe('chrome', function (): void {
    it('heads its modal with its heading, or its label without one, over its description and its icon in its icon color or its own', function (): void {
        expect(($this->modal)(Action::make('archive')->modalHeading('Archive the order')->modalDescription('It leaves the list.')->modalIcon('support:star')->modalIconColor('danger')))
            ->toContainElement('h2', 'Archive the order')
            ->toContainElement('p', 'It leaves the list.')
            ->toContainElement('header svg' . SupportSelectors::color('danger'), 'Star')
            ->and(($this->modal)(Action::make('archive')->color('warning')->modalIcon('support:star')))
            ->toContainElement('h2', 'Archive')
            ->toContainElement('header svg' . SupportSelectors::color('warning'), 'Star');
    });

    it('translates the heading, the description and the submit and cancel labels it is given as messages', function (): void {
        expect(($this->modal)(Action::make('archive')
            ->modalHeading(t('modal.heading', [], 'fixtures-actions'))
            ->modalDescription(t('modal.description', [], 'fixtures-actions'))
            ->modalSubmitActionLabel(t('modal.submit', [], 'fixtures-actions'))
            ->modalCancelActionLabel(t('modal.cancel', [], 'fixtures-actions'))))
            ->toContainElement('h2', 'Archive the order (translated)')
            ->toContainElement('p', 'It leaves the list (translated)')
            ->toContainButtons(SupportSelectors::MODAL_FOOTER . ' ' . SupportSelectors::BUTTON, ['Archive now (translated)', 'Keep it (translated)']);
    });

    it('renders the content and the content footer it is given', function (): void {
        $content = static fn(string $text): Markup => new Markup("<p>{$text}</p>", 'UTF-8');

        expect(($this->modal)(Action::make('archive')->modalContent($content('Three orders move.'))->modalContentFooter($content('Nothing is deleted.'))))
            ->toContainElement('p', 'Three orders move.')
            ->toContainElement('p', 'Nothing is deleted.');
    });

    it('renders a template given as its content, and one a closure returns with the record it is injected', function (): void {
        expect(($this->modal)(Action::make('archive')->modalContent(template('@Fixtures/actions/templated-content.html.twig', ['record' => new Product('Desk')]))))
            ->toContainElement('p', 'Archive Desk')
            ->and(($this->modal)(Action::make('archive')->record(new Product('Lamp'))->modalContent(static fn(Product $record): Template => template('@Fixtures/actions/templated-content.html.twig', ['record' => $record]))))
            ->toContainElement('p', 'Archive Lamp');
    });

    it('opens at 4xl aligned to its start, closable by its button, a click away or ESC, its first field taking the focus, with Submit before Cancel', function (): void {
        $modal = ($this->modal)(Action::make('archive'));

        expect($modal)->toContainElement(SupportSelectors::MODAL_WINDOW . SupportSelectors::modalWidth('4xl') . SupportSelectors::align('start') . ':not([autofocus])')
            ->toContainElement('dialog' . SupportSelectors::MODAL_CLICKABLE . ':not(' . SupportSelectors::modalValue('close-by-escaping') . '):not(' . SupportSelectors::modalValue('close-by-clicking-away') . ')')
            ->toContainElement(SupportSelectors::MODAL_CLOSE_BUTTON)
            ->toContainButtons(SupportSelectors::MODAL_FOOTER . ' ' . SupportSelectors::BUTTON, ['Submit', 'Cancel']);
    });

    it('lays its modal out at the width, alignment and side it is given, a narrow one centered and a slide-over sticking its header and footer unless told otherwise', function (): void {
        expect(($this->modal)(Action::make('archive')->modalWidth('2xl')->modalAlignment(Alignment::Center)))
            ->toContainElement(SupportSelectors::MODAL_WINDOW . SupportSelectors::modalWidth('2xl') . SupportSelectors::align('center'))
            ->and(($this->modal)(Action::make('archive')->modalWidth('sm')))
            ->toContainElement(SupportSelectors::MODAL_WINDOW . SupportSelectors::modalWidth('sm') . SupportSelectors::align('center'))
            ->and(($this->modal)(Action::make('archive')->slideOver()->slideOverPosition(SlideOverPosition::Start)))
            ->toContainElement('dialog' . SupportSelectors::modalSlideOver('start') . SupportSelectors::modalSticky('header') . SupportSelectors::modalSticky('footer'))
            ->and(($this->modal)(Action::make('archive')->slideOver()->stickyModalFooter(false)))
            ->toContainElement('dialog' . SupportSelectors::modalSlideOver('end') . SupportSelectors::modalSticky('header') . ':not(' . SupportSelectors::modalSticky('footer') . ')')
            ->and(($this->modal)(Action::make('archive')->stickyModalHeader()))
            ->toContainElement('dialog' . SupportSelectors::modalSticky('header') . ':not(' . SupportSelectors::modalSlideOver() . '):not(' . SupportSelectors::modalSticky('footer') . ')');
    });

    it('drops its close button, its click-away and ESC dismissal and its autofocus when told, and lets clicks through to the page', function (): void {
        $modal = ($this->modal)(Action::make('archive')->modalCloseButton(false)->closeModalByClickingAway(false)->closeModalByEscaping(false)->modalAutofocus(false));

        expect($modal)->toContainElement('dialog' . SupportSelectors::modalValue('close-by-escaping', 'false') . SupportSelectors::modalValue('close-by-clicking-away', 'false') . ':not(' . SupportSelectors::MODAL_CLICKABLE . ')')
            ->toContainElement(SupportSelectors::MODAL_WINDOW . '[autofocus][tabindex="-1"]')
            ->and($modal->filter(SupportSelectors::MODAL_CLOSE_BUTTON)->count())->toBe(0)
            ->and(($this->modal)(Action::make('archive')->modalClickThrough()))
            ->toContainElement('dialog' . SupportSelectors::MODAL_CLICK_THROUGH . SupportSelectors::modalValue('click-through', 'true') . ':not(' . SupportSelectors::MODAL_CLICKABLE . ')');
    });
});

describe('a confirmation', function (): void {
    it('asks whether to go on in a medium modal centered under a warning icon, Cancel before Confirm in a centered footer', function (): void {
        $modal = ($this->modal)(Action::make('archive')->requiresConfirmation());

        expect($modal)->toContainElement(SupportSelectors::MODAL_WINDOW . SupportSelectors::modalWidth('md') . SupportSelectors::align('center'))
            ->toContainElement('p', 'Are you sure you would like to do this?')
            ->toContainElement(SupportSelectors::MODAL_FOOTER . SupportSelectors::align('center'))
            ->toContainButtons(SupportSelectors::MODAL_FOOTER . ' ' . SupportSelectors::BUTTON, ['Cancel', 'Confirm'])
            ->and($modal->filter('header svg')->each(static fn(Crawler $icon): string => $icon->text()))->toBe(['x-mark', 'exclamation-triangle'])
            ->and(($this->modal)(Action::make('archive'))->filter('header svg')->each(static fn(Crawler $icon): string => $icon->text()))->toBe(['x-mark']);
    });

    it('gives way to the description, icon, submit label, width and alignments it is given', function (): void {
        $modal = ($this->modal)(Action::make('archive')->requiresConfirmation()
            ->modalDescription('It leaves the list.')
            ->modalIcon('support:star')
            ->modalSubmitActionLabel('Archive')
            ->modalWidth('2xl')
            ->modalAlignment(Alignment::Start)
            ->modalFooterActionsAlignment(Alignment::End));

        expect($modal)->toContainElement(SupportSelectors::MODAL_WINDOW . SupportSelectors::modalWidth('2xl') . SupportSelectors::align('start'))
            ->toContainElement('p', 'It leaves the list.')
            ->toContainElement(SupportSelectors::MODAL_FOOTER . SupportSelectors::align('end'))
            ->toContainButtons(SupportSelectors::MODAL_FOOTER . ' ' . SupportSelectors::BUTTON, ['Archive', 'Cancel'])
            ->and($modal->filter('header svg')->each(static fn(Crawler $icon): string => $icon->text()))->toBe(['x-mark', 'Star'])
            ->and($modal->filter('p')->each(static fn(Crawler $paragraph): string => $paragraph->text()))->not->toContain('Are you sure you would like to do this?');
    });
});

describe('footer', function (): void {
    it('renders Submit, then its extra footer actions, then Cancel, under the labels it is given, reversed when centered', function (): void {
        $action = static fn(): Action => Action::make('archive')
            ->extraModalFooterActions([Action::make('saveDraft')])
            ->modalSubmitActionLabel('Archive')
            ->modalCancelActionLabel('Keep it');

        expect(($this->modal)($action()))
            ->toContainButtons(SupportSelectors::MODAL_FOOTER . ' ' . SupportSelectors::BUTTON, ['Archive', 'Save draft', 'Keep it'])
            ->and(($this->modal)($action()->modalFooterActionsAlignment(Alignment::Center)))
            ->toContainButtons(SupportSelectors::MODAL_FOOTER . SupportSelectors::align('center') . ' ' . SupportSelectors::BUTTON, ['Keep it', 'Save draft', 'Archive']);
    });

    it('leaves out a Submit or Cancel set to false, renders the one a closure makes of it, and shows only the visible actions that replace the row', function (): void {
        $buttons = fn(Action $action): array => ($this->modal)($action)->filter(SupportSelectors::MODAL_FOOTER . ' ' . SupportSelectors::BUTTON)->each(static fn(Crawler $button): string => $button->text());

        expect($buttons(Action::make('archive')->modalSubmitAction(false)))->toBe(['Cancel'])
            ->and($buttons(Action::make('archive')->modalCancelAction(false)))->toBe(['Submit'])
            ->and($buttons(Action::make('archive')->modalSubmitAction(fn(Action $action): Action => $action->label('Send'))))->toBe(['Send', 'Cancel'])
            ->and($buttons(Action::make('archive')->extraModalFooterActions([Action::make('saveDraft')])->modalFooterActions([Action::make('print'), Action::make('email')->hidden()])))->toBe(['Print']);
    });

    it('submits the form from its Submit and dismisses the modal in the browser from its Cancel', function (): void {
        expect(($this->modal)(Action::make('archive')))
            ->toContainElement('form' . SupportSelectors::MODAL_WINDOW . Selectors::liveParameter('action', 'callMountedAction') . ' ' . SupportSelectors::MODAL_FOOTER . ' button[type="submit"]', 'Submit')
            ->toContainElement(SupportSelectors::MODAL_FOOTER . ' button[type="button"]' . SupportSelectors::MODAL_DISMISS, 'Cancel');
    });

    it("paints Submit primary for a gray or uncolored action and in the action's color otherwise", function (?string $color, string $submit): void {
        expect(($this->modal)(Action::make('archive')->color($color)))
            ->toContainElement(SupportSelectors::MODAL_FOOTER . ' button[type="submit"]' . SupportSelectors::color($submit), 'Submit');
    })->with([
        'gray' => ['gray', 'primary'],
        'uncolored' => [null, 'primary'],
        'another color' => ['danger', 'danger'],
    ]);

    it('hands a footer action the record of its parent, unless it has one of its own', function (): void {
        $this->seed($lamp = new Product('Lamp'), $desk = new Product('Desk'));
        $label = static fn(Product $record): string => "Stamp {$record->name}";

        expect(($this->modal)(Action::make('archive')->record($lamp)->extraModalFooterActions([
            Action::make('stamp')->label($label),
            Action::make('stampOwn')->record($desk)->label($label),
        ])))->toContainButtons(SupportSelectors::MODAL_FOOTER . ' ' . SupportSelectors::BUTTON, ['Submit', 'Stamp Lamp', 'Stamp Desk', 'Cancel']);
    });
});

describe('modal actions', function (): void {
    it("keeps a modal action of one repeater item on that item, its state and its record, once another item's was read", function (string $setter): void {
        $larder = new Larder();
        $larder->addJar($fig = new LarderJar(label: 'fig', position: 1));
        $larder->addJar($plum = new LarderJar(label: 'plum', position: 2));
        $this->seed($larder);
        $owner = $this->reload($larder);
        $host = new RecordMappingHost();
        $schema = $host->mapping(Repeater::make('jars')->relationship()->components([
            TextInput::make('label')->suffixAction(Action::make('generate')->{$setter}([Action::make('confirm')])),
        ]));
        $schema->record($owner)->fill($owner);
        $confirm = static fn(LarderJar $jar): ?Action => $schema->getAction('generate', "jars.record-{$jar->id}.label")?->getModalAction('confirm');
        $figs = $confirm($fig);
        $plums = $confirm($plum);

        $schema->render($this::getContainer()->get('twig'));

        expect([$figs?->getSchemaComponentState(), $figs?->getRecord()?->label])->toBe(['fig', 'fig'])
            ->and([$plums?->getSchemaComponentState(), $plums?->getRecord()?->label])->toBe(['plum', 'plum']);
    })->with(['registerModalActions', 'extraModalFooterActions', 'modalFooterActions']);
});

describe('extra footer actions', function (): void {
    it('answers an extra footer action under its name below the action, from the component holding the action', function (): void {
        $text = Text::make('Total')->registerActions([
            Action::make('save')->extraModalFooterActions([Action::make('confirm')]),
        ]);

        expect($text->getAction('save.confirm')?->getName())->toBe('confirm')
            ->and($text->getAction('save.confirm')?->getSchemaComponent())->toBe($text);
    });

    it('runs a footer action, or one in a footer group, under the open modal, and the parent again from a create-another action', function (): void {
        $tester = $this->createLiveComponent(ModalChromeHost::class)->mountAction('compose');
        $footer = $tester->render()->crawler()->filter(Selectors::mountedModal(0) . ' ' . SupportSelectors::MODAL_FOOTER);

        expect($footer)->toContainButtons(SupportSelectors::BUTTON, ['Submit', 'Compose another', 'Save draft', 'Cancel'])
            ->toContainElement(SupportSelectors::BUTTON . Selectors::liveParameter('action', 'callMountedAction') . Selectors::liveParameter('arguments', '{"another":true}'), 'Compose another')
            ->toContainElement(SupportSelectors::DROPDOWN_CONTROLLER . ' button' . Selectors::liveParameter('action', 'mountAction') . Selectors::liveParameter('name', 'share'), 'Share');

        $tester->mountAction('saveDraft')->assertActionMounted('compose');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['saveDraft']);

        $tester->mountAction('share')->assertActionMounted('compose');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['share']);

        $tester->callMountedAction(['another' => true])->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['compose: {"another":true}']);
    });
});

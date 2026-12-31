<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\Criteria;
use Sylament\Actions\Action;
use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Infolists\Components\Entry;
use Sylament\Infolists\Components\TextEntry;
use Sylament\Infolists\Components\ViewEntry;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Set;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CabinetDrawer;
use Sylament\Tests\Fixtures\Entity\CabinetLock;
use Sylament\Tests\Fixtures\Infolists\CabinetPage;
use Sylament\Tests\Fixtures\Infolists\DefaultNamedEntry;
use Sylament\Tests\Fixtures\Infolists\PairingEntry;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Sylament\Tests\Fixtures\Schemas\CabinetLayoutForm;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

describe('make()', function (): void {
    it('takes the name its class declares when given none', function (): void {
        expect($this->renderEntry(DefaultNamedEntry::make(), ['code' => '4711']))
            ->toContainElement(Selectors::LABEL, 'Code')
            ->toContainElement(Selectors::CONTENT, '4711');
    });

    it('refuses a blank name, naming its class', function (?string $name): void {
        expect(fn(): ViewEntry => ViewEntry::make($name))
            ->toThrow(LogicException::class, 'Entry of class [' . ViewEntry::class . '] must have a unique name, passed to the [make()] method.');
    })->with([
        'no name' => [null],
        'an empty name' => [''],
    ]);
});

describe('label', function (): void {
    it('is the last segment of its name, humanized, unless given one', function (): void {
        $entry = static fn(string $name): ViewEntry => ViewEntry::make($name)->template('@Fixtures/infolists/plain.html.twig');

        expect($this->renderEntry($entry('author.first_name')))->toContainElement(Selectors::LABEL, 'First name')
            ->and($this->renderEntry($entry('author.first_name')->label('Written by')))->toContainElement(Selectors::LABEL, 'Written by');
    });
});

describe('state', function (): void {
    it('is what it is given in place of the value at its path, or what a closure answers from the record', function (Closure $give, string $shown): void {
        expect($this->renderEntry($give(ViewEntry::make('label')->template('@Fixtures/infolists/plain.html.twig')), new CabinetDrawer('Top')))
            ->toContainElement(Selectors::CONTENT, $shown);
    })->with([
        'state()' => [static fn(Entry $entry): Entry => $entry->state('Bottom'), 'Bottom'],
        'state() with a closure' => [static fn(Entry $entry): Entry => $entry->state(static fn(CabinetDrawer $record): string => "The {$record->label}"), 'The Top'],
        'getStateUsing()' => [static fn(Entry $entry): Entry => $entry->getStateUsing(static fn(CabinetDrawer $record): string => "The {$record->label}"), 'The Top'],
    ]);

    it('is read once for a render, however many of its closures ask for it, each value beside the record of that read', function (string $path, Closure $tooltip): void {
        $cabinet = new class {
            public int $reads = 0;

            /**
             * @return Collection<int, CabinetDrawer>
             */
            public function getDrawers(): Collection
            {
                $this->reads++;

                return new ArrayCollection([new CabinetDrawer('Top'), new CabinetDrawer('Bottom')]);
            }
        };
        $render = $this->renderEntry(PairingEntry::make($path)
            ->label(static fn(mixed $state): string => count($state) . ' drawers')
            ->hint(static fn(mixed $state): string => count($state) . ' labels')
            ->helperText(static fn(mixed $state): string => count($state) . ' checked')
            ->tooltip($tooltip), $cabinet);

        expect($cabinet->reads)->toBe(1)
            ->and($render->filter('[data-pair]')->extract(['_text']))->toBe(['Top', 'Bottom'])
            ->and($render->filter(Selectors::LABEL_COLUMN)->text())->toBe('2 drawers 2 labels')
            ->and($render)->toContainElement(SchemasSelectors::TEXT, '2 checked');
    })->with([
        'a collection' => ['drawers', static fn(CabinetDrawer $state, CabinetDrawer $relatedRecord): string => $state === $relatedRecord ? $state->label : 'Another drawer'],
        'a path across one' => ['drawers.label', static fn(string $state, CabinetDrawer $relatedRecord): string => $state === $relatedRecord->label ? $state : 'Another drawer'],
    ]);

    it('may come from a generator, which its closures read as the list it yields', function (): void {
        $runs = 0;
        $render = $this->renderEntry(PairingEntry::make('labels')
            ->state(static function () use (&$runs): Generator {
                $runs++;

                yield from ['Top', 'Middle'];
                yield from ['Bottom'];
            })
            ->hint(static fn(array $state): string => count($state) . ' labels')
            ->tooltip(static fn(string $state): string => $state));

        expect($render->filter('[data-pair]')->extract(['_text']))->toBe(['Top', 'Middle', 'Bottom'])
            ->and($render)->toContainElement(Selectors::LABEL_COLUMN, 'Labels 3 labels')
            ->and($runs)->toBe(1);
    });

    it('is what one of its closures gives it during a render for whatever the render asks after', function (): void {
        $render = $this->renderEntry(ViewEntry::make('label')->template('@Fixtures/infolists/plain.html.twig')
            ->state('Top')
            ->label(static function (Entry $component, string $state): string {
                $component->state('Bottom');

                return "{$state}, then {$component->getState()}";
            })
            ->hint(static fn(string $state): string => "now {$state}"));

        expect($render)->toContainElement(Selectors::LABEL_COLUMN, 'Top, then Bottom now Bottom');
    });

    it('is read anew by the next render, one that follows a failed one included, and by a clone taken meanwhile', function (): void {
        $drawer = new CabinetDrawer('Top');
        $clone = null;
        $isBroken = false;
        $schema = Schema::make()->record($drawer)->components([
            $entry = ViewEntry::make('label')->template('@Fixtures/infolists/plain.html.twig')->hint(static function (Entry $component, string $state) use (&$clone, &$isBroken): string {
                $clone ??= $component->getClone();

                return $isBroken ? throw new DomainException('The closure failed.') : "Now {$state}";
            }),
        ]);

        expect($this->renderViewComponent($schema))->toContainElement(Selectors::CONTENT, 'Top');

        $drawer->label = 'Middle';

        expect($clone->getState())->toBe('Middle')
            ->and($this->renderViewComponent($schema))->toContainElement(Selectors::CONTENT, 'Middle');

        $drawer->label = 'Lower';
        $isBroken = true;

        expect(fn(): mixed => $this->renderViewComponent($entry))->toThrow(Exception::class, 'The closure failed.');

        $drawer->label = 'Bottom';
        $isBroken = false;

        expect($entry->getState())->toBe('Bottom')
            ->and($this->renderViewComponent($schema))->toContainElement(Selectors::LABEL_COLUMN, 'Label Now Bottom');
    });
});

describe('on a live page', function (): void {
    beforeEach(function (): void {
        $this->cabinet = new Cabinet(['code' => '4711', 'secret' => 'Behind the clock']);
        $this->cabinet->addDrawer(new CabinetDrawer('Top'));
        $this->cabinet->addDrawer(new CabinetDrawer('Bottom'));
        $this->seed($this->cabinet);
    });

    it('sends the browser its value in the markup alone, and nothing of a hidden one', function (): void {
        CabinetPage::layOut(static fn(): array => [
            ViewEntry::make('details.code')->template('@Fixtures/infolists/plain.html.twig'),
            ViewEntry::make('details.secret')->template('@Fixtures/infolists/plain.html.twig')->visible(false),
        ]);
        $tester = $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id])->refresh();
        $markup = $tester->render()->toString();

        expect($tester->render()->crawler())->toContainElement(Selectors::CONTENT, '4711')
            ->and(json_encode($this::liveProps($tester->render()->crawler()), JSON_THROW_ON_ERROR))->not->toContain('4711')
            ->and($markup)->not->toContain('Behind the clock');
    });

    it('runs the statement of a state that queries once on a page load and once on a live request, its label and tooltip over that state included', function (): void {
        CabinetPage::layOut(static fn(): array => [
            PairingEntry::make('drawers')
                ->state(static fn(Cabinet $record): Collection => $record->drawers->matching(Criteria::create(true)->where(Criteria::expr()->neq('label', 'Hidden'))))
                ->label(static fn(Collection $state): string => count($state) . ' drawers')
                ->tooltip(static fn(CabinetDrawer $state): string => $state->label),
        ]);
        $queries = fn(): array => array_filter($this->statementsRun(), static fn(string $sql): bool => str_contains($sql, 'FROM CabinetDrawer'));
        $tester = $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id]);

        expect($tester->render()->crawler())->toContainElement(Selectors::LABEL, '2 drawers')
            ->and($queries())->toHaveCount(1)
            ->and($tester->refresh()->render()->crawler()->filter('[data-pair]')->extract(['_text']))->toBe(['Top', 'Bottom'])
            ->and($queries())->toHaveCount(1);
    });

    it('opens the modal of its action on the record when its content is clicked', function (): void {
        CabinetPage::layOut(static fn(): array => [
            ViewEntry::make('details.code')->template('@Fixtures/infolists/plain.html.twig')->action(
                Action::make('recode')->requiresConfirmation()->modalHeading(static fn(Cabinet $record, string $state): string => "Recode cabinet {$record->id}, now {$state}?"),
            ),
        ]);
        $tester = $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id]);
        $button = $tester->render()->crawler()->filter(ActionsSelectors::trigger('recode') . Selectors::content());

        $tester->call('mountAction', [
            'name' => $button->attr('data-live-name-param'),
            'context' => json_decode((string) $button->attr('data-live-context-param'), true, flags: JSON_THROW_ON_ERROR),
        ]);

        expect($tester->render()->crawler())->toContainElement(SupportSelectors::MODAL_HEADING, "Recode cabinet {$this->cabinet->id}, now 4711?");
    });

    it('keeps its content button enabled while a request runs, so the button keeps the focus', function (): void {
        $entry = TextEntry::make('label')->action(Action::make('retitle'));

        expect($this->renderEntry($entry, new CabinetDrawer('Oak'))->filter(ActionsSelectors::trigger('retitle') . Selectors::content())->attr('data-loading'))->toBeNull();
    });

    it('shows what an action changed in the response of the action, each value beside its own record', function (): void {
        CabinetPage::layOut(static fn(): array => [
            PairingEntry::make('drawers.label')
                ->tooltip(static fn(string $state, CabinetDrawer $relatedRecord): string => "{$state} is {$relatedRecord->label}")
                ->hintAction(Action::make('rearrange')->action(static function (Cabinet $record): void {
                    $record->removeDrawer($record->drawers->first());
                    $record->addDrawer(new CabinetDrawer('Hidden'));
                })),
        ]);
        $tester = $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id]);

        expect($tester->render()->crawler()->filter('[data-pair]')->extract(['_text']))->toBe(['Top is Top', 'Bottom is Bottom'])
            ->and($tester->callAction(TestAction::make('rearrange')->schemaComponent('drawers.label', schema: 'card'))->render()->crawler()->filter('[data-pair]')->extract(['_text']))
            ->toBe(['Bottom is Bottom', 'Hidden is Hidden']);
    });

    it('shows the record in the modal of an action, sending the browser its value in the markup alone', function (): void {
        CabinetPage::layOut(static fn(): array => [
            ViewEntry::make('id')->template('@Fixtures/infolists/plain.html.twig')->hintAction(
                Action::make('inspect')->schema([ViewEntry::make('details.code')->template('@Fixtures/infolists/plain.html.twig')]),
            ),
        ]);
        $crawler = $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id])
            ->mountAction(TestAction::make('inspect')->schemaComponent('id', schema: 'card'))
            ->render()
            ->crawler();

        expect($crawler)->toContainElement(SupportSelectors::OPEN_MODAL . ' ' . Selectors::CONTENT, '4711')
            ->and(json_encode($this::liveProps($crawler), JSON_THROW_ON_ERROR))->not->toContain('4711');
    });
});

describe('in a form', function (): void {
    beforeEach(function (): void {
        $this->cabinet = new Cabinet(['code' => '4711', 'shelf' => 'B2']);
        $this->cabinet->addDrawer(new CabinetDrawer('Top', ['code' => 'T1']));
        $this->cabinet->addDrawer(new CabinetDrawer('Bottom', ['code' => 'B1']));
        $this->seed($this->cabinet);
    });

    it('leaves a field of its name the value that is typed and saved, showing the stored one beside it', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            ViewEntry::make('details.code')->template('@Fixtures/infolists/plain.html.twig')->helperText('As stored.'),
            TextInput::make('details.code'),
            ViewEntry::make('details.shelf')->template('@Fixtures/infolists/plain.html.twig'),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();

        expect($tester->component()->data)->toBe(['details' => ['code' => '4711']]);

        $tester->set('data.details.code', '0815');

        expect($tester->render()->crawler()->filter(Selectors::CONTENT)->extract(['_text']))->toBe(['4711', 'B2']);

        $tester->call('save');

        expect($this->reload($this->cabinet)->details)->toEqual(['code' => '0815', 'shelf' => 'B2'])
            ->and($tester->render()->crawler()->filter(Selectors::CONTENT)->extract(['_text']))->toBe(['0815', 'B2']);
    });

    it('saves nothing in a relationship section that holds entries alone, a missing record staying missing', function (?CabinetLock $lock, array $shown): void {
        $this->cabinet->lock = $lock;
        $this->seed($this->cabinet);
        CabinetLayoutForm::layOut(static fn(): array => [
            TextInput::make('details.shelf'),
            Section::make()->relationship('lock')->components([ViewEntry::make('kind')->template('@Fixtures/infolists/plain.html.twig')->hint('Read-only')]),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();

        expect($tester->component()->data)->toBe(['details' => ['shelf' => 'B2']])
            ->and($tester->render()->crawler()->filter(Selectors::CONTENT)->extract(['_text']))->toBe($shown);

        $tester->call('save');

        expect($this->reload($this->cabinet)->lock?->kind)->toBe($lock?->kind)
            ->and($this->entityManager()->getRepository(CabinetLock::class)->count())->toBe($lock instanceof CabinetLock ? 1 : 0);
    })->with([
        'a stored one' => [fn(): CabinetLock => new CabinetLock('Padlock'), ['Padlock']],
        'none' => [null, ['']],
    ]);

    it('shows the stored item of a relationship repeater and leaves what the item does not edit as it is', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            Repeater::make('drawers')->relationship()->components([
                TextInput::make('label'),
                ViewEntry::make('details.code')->template('@Fixtures/infolists/plain.html.twig')->hint('Read-only'),
            ]),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();

        expect($tester->render()->crawler()->filter(Selectors::CONTENT)->extract(['_text']))->toBe(['T1', 'B1'])
            ->and(json_encode($tester->component()->data, JSON_THROW_ON_ERROR))->not->toContain('T1');

        $items = array_keys($tester->component()->data['drawers']);
        $tester->set("data.drawers.{$items[0]}.label", 'Upper')->call('save');

        expect($this->reload($this->cabinet)->drawers->map(static fn(CabinetDrawer $drawer): array => [$drawer->label, $drawer->details])->getValues())
            ->toEqual([['Upper', ['code' => 'T1']], ['Bottom', ['code' => 'B1']]]);
    });

    it('leaves what is typed into a field in one of its slots unsaved, and the stored value it shows as it is', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            ViewEntry::make('details.code')->template('@Fixtures/infolists/plain.html.twig')->belowContent(TextInput::make('note')),
            TextInput::make('details.shelf'),
        ]);
        $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])
            ->set('data.details.code.note', 'Typed')
            ->set('data.details.shelf', 'C3')
            ->call('save');

        expect($this->reload($this->cabinet)->details)->toEqual(['code' => '4711', 'shelf' => 'C3']);
    });

    it('shows what is set at its path in that response, and the stored value again in the next, writing nothing to the form', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            ViewEntry::make('details.code')->template('@Fixtures/infolists/plain.html.twig'),
            TextInput::make('details.shelf')->live()->afterStateUpdated(static fn(Set $set, string $state): mixed => $set('details.code', "On {$state}")),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh()->set('data.details.shelf', 'C3');

        expect($tester->render()->crawler())->toContainElement(Selectors::CONTENT, 'On C3')
            ->and($tester->component()->data)->toBe(['details' => ['shelf' => 'C3']])
            ->and($tester->refresh()->render()->crawler())->toContainElement(Selectors::CONTENT, '4711');
    });

    it('adds no read of the record to the fill of its form, its hint and helper text included', function (): void {
        $record = new class {
            public int $reads = 0;

            public string $title {
                get {
                    $this->reads++;

                    return 'Dune';
                }
            }
        };
        $readsOfFill = function (Component ...$components) use ($record): int {
            $record->reads = 0;
            $this->validatingRecordMappingHost()->mapping(TextInput::make('title'), ...$components)->record($record)->fill($record);

            return $record->reads;
        };

        expect($readsOfFill(ViewEntry::make('note')->hint('Read-only')->helperText('As stored.')))->toBe($readsOfFill());
    });

    it('shows the same once the form is filled as on every request after it, running no hook of the fill', function (): void {
        $schema = $this->validatingRecordMappingHost()
            ->mapping(ViewEntry::make('details.code')->template('@Fixtures/infolists/plain.html.twig')->formatStateUsing(static fn(string $state): string => "No. {$state}"))
            ->record($this->cabinet);

        expect($this->renderViewComponent($schema->fill($this->cabinet)))->toContainElement(Selectors::CONTENT, '4711');
    });
});

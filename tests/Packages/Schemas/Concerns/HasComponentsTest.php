<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\Selectors;
use Sylament\Tests\Fixtures\Support\RenderCount;
use Twig\Markup;

use function Sylament\Support\template;
use function Symfony\Component\Translation\t;

describe('components', function (): void {
    it('resolves children given as a closure when it renders, a string as text and markup as HTML', function (): void {
        $schema = Schema::make()->components(static fn(): array => [
            'Plain words',
            new Markup('<em>Marked up</em>', 'UTF-8'),
        ]);

        expect($this->renderViewComponent($schema))
            ->toContainElement(Selectors::COMPONENT_CELL . ' ' . Selectors::TEXT, 'Plain words')
            ->toContainElement(Selectors::COMPONENT_CELL . ' em', 'Marked up');
    });

    it('renders a template child as HTML, in a clone of its schema too', function (): void {
        $schema = Schema::make()->components([template('@Fixtures/support/counted-greeting.html.twig', ['greeting' => 'Hello', 'count' => new RenderCount()])]);

        expect($this->renderViewComponent($schema->getClone()))
            ->toContainElement(Selectors::COMPONENT_CELL . ' p', 'Hello, render 1')
            ->not->toContainElement(Selectors::COMPONENT_CELL . ' ' . Selectors::TEXT);
    });

    it('gives the members of an action group child the context of the clone that holds them', function (): void {
        $schema = Schema::make()->key('order')->components([ActionGroup::make([Action::make('publish'), Action::make('archive')]), Action::make('preview')]);

        expect($this->renderViewComponent($schema->getClone()->key('copy')))
            ->toContainButtons('button[data-live-context-param=\'{"schemaComponent":"copy"}\']', ['Publish', 'Archive', 'Preview']);
    });

    it('renders a message child escaped, as the text it translates to', function (): void {
        $schema = Schema::make()->components([t('raw', ['x' => '<b>x</b>'], 'fixtures-schemas')]);

        expect($this->renderViewComponent($schema))
            ->toContainElement(Selectors::COMPONENT_CELL . ' ' . Selectors::TEXT, 'Hello <b>x</b>')
            ->not->toContainElement(Selectors::COMPONENT_CELL . ' b');
    });
});

describe('getFlatComponents', function (): void {
    it('lists every component in order, its nested ones after it, and each action and action group without what a group holds', function (): void {
        $nested = Text::make('Nested');
        $section = Section::make('Billing')->components([$nested]);
        $archive = Action::make('archive');
        $group = ActionGroup::make([Action::make('export')]);
        $concealed = Text::make('Concealed')->hidden();

        $schema = Schema::make()->components([$section, $archive, $group, $concealed]);

        expect($schema->getFlatComponents())->toBe([$section, $nested, $archive, $group, $concealed])
            ->and($schema->getFlatComponents(withActions: false, withHidden: false))->toBe([$section, $nested]);
    });
});

describe('getComponent', function (): void {
    it('finds a component by its key under the schema, by its absolute key or by a test, and a hidden one only when asked', function (): void {
        $city = TextInput::make('city');
        $zip = TextInput::make('zip')->hidden();
        $section = Section::make('Billing')->key('billing')->components([$city, $zip]);

        $schema = Schema::make()->key('form')->components([$section, Action::make('archive')]);

        expect($schema->getComponent('billing.city'))->toBe($city)
            ->and($schema->getComponent('form.billing.city', isAbsoluteKey: true))->toBe($city)
            ->and($schema->getComponent(static fn(object $component): bool => $component instanceof Section))->toBe($section)
            ->and($schema->getComponent(static fn(object $component): bool => $component instanceof Group))->toBeNull()
            ->and($schema->getComponent('billing.zip'))->toBeNull()
            ->and($schema->getComponent('billing.zip', withHidden: true))->toBe($zip);
    });
});

describe('getComponentByStatePath', function (): void {
    it('finds the component an absolute state path leads to, unless it sits inside a component it is told to skip', function (): void {
        $city = TextInput::make('city');
        $address = Group::make([$city])->statePath('address');

        $schema = Schema::make()->statePath('data')->components([$address]);

        expect($schema->getComponentByStatePath('data.address.city'))->toBe($city)
            ->and($schema->getComponentByStatePath('data.address'))->toBe($address)
            ->and($schema->getComponentByStatePath('data.address.city', [$address]))->toBeNull();
    });

    it('finds the component that holds the state before one that only displays it, which it finds when there is no other', function (): void {
        $city = TextInput::make('city');
        $shown = Group::make([DisplayOnlyComponent::make('city')])->statePath('address');
        $address = Group::make([DisplayOnlyComponent::make('city'), $city])->statePath('address');
        $country = DisplayOnlyComponent::make('country');

        $schema = Schema::make()->statePath('data')->components([$country, $shown, Section::make()->components([$address]), DisplayOnlyComponent::make('country')]);

        expect($schema->getComponentByStatePath('data.address.city'))->toBe($city)
            ->and($schema->getComponentByStatePath('data.address'))->toBe($address)
            ->and($schema->getComponentByStatePath('data.country'))->toBe($country);
    });

    it('builds nothing to look past a component that only displays, so what is built from its value can be', function (Closure $layout): void {
        $schema = Schema::make()->record(['price' => 3, 'quantity' => 4])->components([
            DisplayOnlyComponent::make('price'),
            DisplayOnlyComponent::make('quantity'),
            $total = DisplayOnlyComponent::make('total')->constantState(static fn(Get $get): int => $get('price') * $get('quantity')),
            $layout(static fn(Get $get): array => $get('total') > 10 ? [Text::make('Bulk')] : []),
        ]);

        expect($this->renderViewComponent($schema))->toContainElement(Selectors::TEXT, 'Bulk')
            ->and($total->getState())->toBe(12);
    })->with([
        'as the children of a layout' => [fn(Closure $children): Section => Section::make()->components($children)],
        'in a slot of one' => [fn(Closure $children): Section => Section::make()->footer($children)],
        'as the children of one inside another' => [fn(Closure $children): Section => Section::make()->components([Group::make($children)])],
    ]);

    it('finds a field past a component that only displays its path among the components declared, and in a closure once it has built them', function (): void {
        $runs = 0;
        $kind = TextInput::make('kind');
        $size = TextInput::make('size');
        $schema = Schema::make()->statePath('data')->components([
            $shownSize = DisplayOnlyComponent::make('size'),
            DisplayOnlyComponent::make('kind'),
            Section::make()->components(static function () use (&$runs, $size): array {
                $runs++;

                return [$size];
            }),
            Section::make()->components([Group::make([$kind])]),
        ]);

        expect($schema->getComponentByStatePath('data.kind'))->toBe($kind)
            ->and($schema->getComponentByStatePath('data.size'))->toBe($shownSize)
            ->and($runs)->toBe(0);

        $schema->getFlatComponents();

        expect($schema->getComponentByStatePath('data.size'))->toBe($size)
            ->and($runs)->toBe(1);
    });
});

describe('getAction', function (): void {
    it('finds an action among its children, in an action group, in a keyed schema the nested key leads to and on the component the key names, skipping hidden components', function (): void {
        $archive = Action::make('archive');
        $export = Action::make('export');
        $deep = Action::make('deep');
        $clear = Action::make('clear');

        $schema = Schema::make()->components([
            $archive,
            ActionGroup::make([$export]),
            Section::make('Billing')->key('billing')->components(Schema::make()->key('inner')->components([$deep])),
            TextInput::make('code')->suffixAction($clear),
            Section::make('Concealed')->hidden()->components([Action::make('concealed')]),
        ]);

        expect($schema->getAction('archive'))->toBe($archive)
            ->and($schema->getAction('export'))->toBe($export)
            ->and($schema->getAction('deep', 'billing.inner'))->toBe($deep)
            ->and($schema->getAction('deep'))->toBeNull()
            ->and($schema->getAction('clear', 'code'))->toBe($clear)
            ->and($schema->getAction('clear'))->toBeNull()
            ->and($schema->getAction('concealed'))->toBeNull();
    });
});

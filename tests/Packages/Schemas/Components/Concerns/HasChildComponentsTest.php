<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Actions;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\Record\CatalogueCard;
use Sylament\Tests\Fixtures\Schemas\RecordMappingHost;
use Sylament\Tests\Fixtures\Schemas\Selectors;
use Sylament\Tests\Fixtures\Support\RenderCount;
use Symfony\Component\DomCrawler\Crawler;

use function Sylament\Support\template;

it('answers the child schemas it has without running the closure that builds them again', function (): void {
    $runs = 0;
    $host = new RecordMappingHost();
    $host->data = ['books' => ['a' => ['title' => 'Dune']]];
    $schema = $host->mapping($repeater = Repeater::make('books')->components(static function () use (&$runs): array {
        $runs++;

        return [TextInput::make('title')];
    }));
    $schema->getComponents();

    expect($repeater->getChildSchemas(shouldBuild: false))->toBe([]);

    $repeater->getChildSchemas();
    $host->data['books']['b'] = ['title' => 'Emma'];
    $runs = 0;

    expect($repeater->getChildSchemas(shouldBuild: false))->toHaveCount(1)
        ->and($runs)->toBe(0)
        ->and($repeater->getChildSchemas())->toHaveCount(2);
});

describe('slots', function (): void {
    it('renders its children and each named slot it is given', function (): void {
        $render = $this->renderSchemaComponent(Section::make('Order')
            ->components([Text::make('In the content')])
            ->afterHeader([Text::make('After the header')])
            ->footer(Text::make('In the footer')));

        expect($render)
            ->toContainElement(Selectors::SECTION_CONTENT . ' ' . Selectors::TEXT, 'In the content')
            ->toContainElement('header ' . Selectors::TEXT, 'After the header')
            ->toContainElement('footer ' . Selectors::TEXT, 'In the footer');
    });

    it('renders a template a slot is given as HTML, in a clone of the component too', function (): void {
        $section = Section::make('Order')->footer([template('@Fixtures/support/counted-greeting.html.twig', ['greeting' => 'Hello', 'count' => new RenderCount()])]);

        expect($this->renderSchemaComponent($section->getClone()))->toContainElement('footer p', 'Hello, render 1');
    });

    it('gives the members of an action group the context that mounts them, in a clone of the component too', function (): void {
        $actions = Actions::make([ActionGroup::make([Action::make('publish'), Action::make('archive')]), Action::make('preview')]);

        expect($this->renderSchemaComponent($actions->getClone()))
            ->toContainButtons('button[data-live-context-param=\'{"schemaComponent":"schema"}\']', ['Publish', 'Archive', 'Preview']);
    });

    it('replaces what a slot held when it is given again, rather than adding to it', function (): void {
        $render = $this->renderSchemaComponent(Section::make('Order')
            ->components([Text::make('a')])
            ->footer([Text::make('First footer')])
            ->footer([Text::make('Second footer')]));

        expect($render)
            ->toContainElement(Selectors::TEXT, 'Second footer')
            ->and($render->filter(Selectors::TEXT)->each(static fn(Crawler $text): string => $text->text()))->not->toContain('First footer');
    });

    it('takes one child on its own as well as a list', function (Closure $child): void {
        expect($this->renderSchemaComponent(Section::make('Order')->components($child())))
            ->toContainElement(Selectors::SECTION_CONTENT . ' ' . Selectors::TEXT, 'Alone');
    })->with([
        'a component' => [static fn(): Text => Text::make('Alone')],
        'a string' => [static fn(): string => 'Alone'],
    ]);

    it('materializes a named slot afresh on every read, so a slot closure sees what changed since', function (): void {
        $label = 'First read';
        $section = Section::make('Order')
            ->components([Text::make('a')])
            ->footer(static function () use (&$label): array {
                return [Text::make($label)];
            });

        expect($this->renderSchemaComponent($section))->toContainElement(Selectors::TEXT, 'First read');

        $label = 'Second read';

        expect($this->renderSchemaComponent($section))->toContainElement(Selectors::TEXT, 'Second read');
    });

    it('renders a slot of actions in a schema bound to no live host', function (): void {
        expect($this->renderViewComponent(Schema::make()->components([Section::make('Order')->headerActions([Action::make('edit')])])))
            ->toContainButtons('header button', ['Edit']);
    });
});

describe('components that only display among the children', function (): void {
    beforeEach(function (): void {
        $this->host = $this->validatingRecordMappingHost();
        $this->card = new CatalogueCard();
        $this->card->title = 'Dune';
        $this->card->meta = ['isbn' => '0441013597', 'title' => 'Dune'];
    });

    it('leave the field whose slot holds one a field, which fills and saves its own value', function (): void {
        $schema = $this->host->mapping(TextInput::make('title')->belowContent(DisplayOnlyComponent::make('shelfMark')))->record($this->card);
        $schema->fill($this->card);

        expect($this->host->data)->toBe(['title' => 'Dune']);

        $this->host->data['title'] = 'Emma';

        expect($schema->getState())->toBe(['title' => 'Emma'])
            ->and($schema->getData()->title)->toBe('Emma');
    });

    it('leave a group that holds nothing else out of the bag, the value at its path with it', function (): void {
        $schema = $this->host->mapping(TextInput::make('title'), Group::make([DisplayOnlyComponent::make('isbn')])->statePath('meta'))->record($this->card);
        $schema->fill($this->card);

        expect($this->host->data)->toBe(['title' => 'Dune'])
            ->and($schema->getState())->toBe(['title' => 'Dune'])
            ->and($schema->getData()->meta)->toBe(['isbn' => '0441013597', 'title' => 'Dune']);
    });

    it('leave a group that holds a field as well to its field, saving the rest of the value at its path as it is', function (): void {
        $schema = $this->host->mapping(Group::make([DisplayOnlyComponent::make('isbn'), TextInput::make('title')])->statePath('meta'))->record($this->card);
        $schema->fill($this->card);

        expect($this->host->data)->toBe(['meta' => ['title' => 'Dune']]);

        $this->host->data['meta']['title'] = 'Emma';

        expect($schema->getState())->toBe(['meta' => ['title' => 'Emma']])
            ->and($schema->getData()->meta)->toBe(['isbn' => '0441013597', 'title' => 'Emma']);
    });

    it('leave a component that declares itself state-bound the value at its path', function (): void {
        $holder = new class extends Group {
            public function isStateBound(): bool
            {
                return true;
            }
        };
        $schema = $this->host->mapping($holder->statePath('meta')->components([DisplayOnlyComponent::make('isbn')]))->record($this->card);
        $schema->fill($this->card);

        expect($this->host->data)->toBe(['meta' => ['isbn' => '0441013597', 'title' => 'Dune']])
            ->and($schema->getData(['meta' => ['title' => 'Emma']])->meta)->toBe(['title' => 'Emma']);
    });

    it('leave a field a field while nothing has built the slot whose closure answers one', function (): void {
        $this->host->mapping($field = TextInput::make('title')->belowContent(static fn(): array => [DisplayOnlyComponent::make('shelfMark')]))->getComponents();

        expect($field->hasPathBearingDescendants())->toBeFalse();
    });

    it('are each asked once whether they hold state, however deep the layouts around them are nested', function (): void {
        $display = new class extends DisplayOnlyComponent {
            public int $questions = 0;

            public function isStateBound(): bool
            {
                $this->questions++;

                return parent::isStateBound();
            }
        };
        $layout = Group::make([$display->statePath('isbn')])->statePath('level');

        for ($depth = 1; $depth <= 10; $depth++) {
            $layout = Group::make([$layout])->statePath('level');
        }

        expect($layout->isStateBound())->toBeFalse()
            ->and($display->questions)->toBe(1);
    });

    it('make a section a holder of state once its slot or that of its clone may hold a field', function (): void {
        $slot = static fn(Section $component): array => $component->getStatePath(isAbsolute: false) === 'copy' ? [TextInput::make('title')] : [DisplayOnlyComponent::make('isbn')];
        $section = Section::make('Card')->statePath('meta')->components([DisplayOnlyComponent::make('title')])->footer($slot);
        $this->host->mapping($section)->getFlatComponents();

        expect($section->isStateBound())->toBeFalse()
            ->and($section->getClone()->statePath('copy')->isStateBound())->toBeTrue();

        $section->footer(static fn(): array => [TextInput::make('title')]);

        expect($section->isStateBound())->toBeTrue();
    });

    it('make a group a holder of state once it is given a field', function (): void {
        $group = Group::make([DisplayOnlyComponent::make('isbn')])->statePath('meta');
        $outer = Group::make([Section::make('Card')->components([$group])])->statePath('card');
        $this->host->mapping($outer)->getFlatComponents();

        expect($group->isStateBound())->toBeFalse()
            ->and($outer->isStateBound())->toBeFalse();

        $group->components([TextInput::make('title')]);

        expect($group->isStateBound())->toBeTrue()
            ->and($outer->isStateBound())->toBeTrue();
    });
});

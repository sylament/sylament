<?php

declare(strict_types=1);

use Sylament\Panels\Twig\Components\GlobalSearch;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\GlobalSearch\ShelfGlobalSearchProvider;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;

it('renders a labelled search field on a controller of its own inside the live root, and no results panel before a term', function (): void {
    $tester = $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'search']);
    $search = $tester->render()->crawler();
    $input = $search->filter('input' . Selectors::GLOBAL_SEARCH_INPUT);

    expect($search->filter(Selectors::GLOBAL_SEARCH)->attr('data-controller'))->toBe('live')
        ->and($search->filter(Selectors::GLOBAL_SEARCH . ' ' . Selectors::GLOBAL_SEARCH_CONTROLLER))->toHaveCount(1)
        ->and($search->filter('label[for="sy-pa-global-search-input"]')->text())->toBe('Global search')
        ->and([$input->attr('type'), $input->attr('placeholder'), $input->attr('data-sylament--panels--global-search-target'), $input->attr('data-action')])
        ->toBe(['search', 'Search', 'input', 'keydown.down->sylament--panels--global-search#focusFirstResult input->sylament--panels--global-search#inputChanged'])
        ->and($search->filter(SupportSelectors::PREFIX_ICON)->text())->toBe('magnifying-glass-20-solid')
        ->and($search->filter(Selectors::GLOBAL_SEARCH_RESULTS))->toHaveCount(0)
        ->and($tester->set('search', '   ')->render()->crawler()->filter(Selectors::GLOBAL_SEARCH_RESULTS))->toHaveCount(0);
});

it('describes the field with its keyboard instructions and leaves its status region empty, handing the controller the texts it announces', function (): void {
    $search = $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'search'])->render()->crawler();
    $input = $search->filter('input' . Selectors::GLOBAL_SEARCH_INPUT);
    $status = $search->filter(Selectors::GLOBAL_SEARCH_CONTROLLER . ' [role="status"]');
    $controller = $search->filter(Selectors::GLOBAL_SEARCH_CONTROLLER);

    expect($search)->toContainElement('#' . $input->attr('aria-describedby'), 'Press Down arrow to browse results. Use Up and Down arrows to move between results and their actions. Press Escape to close results.')
        ->and($input->attr('aria-controls'))->toBeNull()
        ->and([$status->count(), $status->text(), $status->attr('aria-atomic'), $status->attr('data-live-ignore') !== null, $status->attr('data-sylament--panels--global-search-target')])
        ->toBe([1, '', 'true', true, 'status'])
        ->and([$controller->attr('data-sylament--panels--global-search-loading-message-value'), $controller->attr('data-sylament--panels--global-search-failure-message-value')])
        ->toBe(['Searching...', 'Search has not completed. Reload the page to try again.']);
});

it('names the results region the field controls and puts the text the status region announces for it on it, for no, one and several results', function (): void {
    $this->seed(new Article('Moon landing'), new Article('Moon harvest'));
    $render = fn (string $panelId, string $term): Crawler => $this->createLiveComponent(GlobalSearch::class, ['panelId' => $panelId])->set('search', $term)->render()->crawler();
    $message = fn (Crawler $search): ?string => $search->filter(Selectors::GLOBAL_SEARCH_RESULTS)->attr('data-message');

    $several = $render('search', 'Moon');
    $results = $several->filter(Selectors::GLOBAL_SEARCH_RESULTS);

    expect($several->filter('input' . Selectors::GLOBAL_SEARCH_INPUT)->attr('aria-controls'))->toBe($results->attr('id'))
        ->and([$results->attr('role'), $results->attr('aria-label'), $message($several)])->toBe(['region', 'Global search results', '8 results shown.'])
        ->and($several->filter('.sy-pa-global-search-result'))->toHaveCount(8)
        ->and($several->filter(Selectors::GLOBAL_SEARCH_CONTROLLER . ' [role="status"]')->text())->toBe('')
        ->and($message($render('search-custom', 'maps')))->toBe('1 result shown.')
        ->and($message($render('search', 'Mars')))->toBe('No search results found.');
});

it('says a search found nothing in the results panel the controller navigates', function (): void {
    $results = $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'search'])->set('search', 'Moon')->render()->crawler()->filter(Selectors::GLOBAL_SEARCH_RESULTS);

    expect([$results->attr('data-sylament--panels--global-search-target'), $results->attr('data-action'), $results->text()])
        ->toBe(['resultsPanel', 'keydown->sylament--panels--global-search#navigate', 'No search results found.'])
        ->and($results->filter(Selectors::GLOBAL_SEARCH_RESULT_GROUP))->toHaveCount(0);
});

it('lists each category under its heading, every result a link that closes the panel, with its details labelled or not and its visible actions', function (): void {
    $this->seed($landing = new Article('Moon landing'), $harvest = new Article('Harvest moon'));

    $search = $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'search'])->set('search', 'moon')->render()->crawler();
    $group = $search->filter(Selectors::GLOBAL_SEARCH_RESULT_GROUP)->reduce(fn (Crawler $group): bool => $group->filter(Selectors::GLOBAL_SEARCH_RESULT_GROUP_HEADING)->text() === 'annotated articles');

    $results = $group->filter('.sy-pa-global-search-result')->each(fn (Crawler $result): array => [
        $result->filter(Selectors::GLOBAL_SEARCH_RESULT_LINK)->attr('href'),
        $result->filter(Selectors::GLOBAL_SEARCH_RESULT_LINK)->attr('data-action'),
        $result->filter(Selectors::GLOBAL_SEARCH_RESULT_HEADING . ' b')->text(),
        $result->filter('dt')->each(fn (Crawler $label): string => $label->text()),
        $result->filter('dd')->each(fn (Crawler $value): string => $value->text()),
        $result->filter('.sy-pa-global-search-result-actions ' . SupportSelectors::SMALL_LINK)->each(fn (Crawler $action): string => (string) $action->attr('href')),
    ]);
    usort($results, static fn (array $one, array $other): int => strcmp($one[2], $other[2]));

    expect($results)->toBe([
        ["http://localhost/search/annotated-article-searches/{$harvest->id}", 'sylament--panels--global-search#close', 'Harvest moon', [], ['Harvest moon'], ["/open/{$harvest->id}", '/pinned/Pinned']],
        ["http://localhost/search/annotated-article-searches/{$landing->id}", 'sylament--panels--global-search#close', 'Moon landing', ['Title:', 'Words:'], ['Moon landing', '2'], ["/open/{$landing->id}", '/pinned/Pinned']],
    ]);
});

it('searches the term it was given trimmed, so a padded term searched whole still matches', function (): void {
    $this->seed(new Article('Red oak'), new Article('Oak, red'));

    $search = $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'search'])->set('search', '  Red oak ')->render()->crawler();

    expect($this->globalSearchCategories($search)['verbatim articles'] ?? null)->toBe(['Red oak']);
});

it('searches the panel it mounted on in every live request after', function (): void {
    $this->seed(new Article('Moon'));
    $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'search']));

    $search = $this->createLiveComponent(GlobalSearch::class)->set('search', 'Moon')->render()->crawler();

    expect(array_keys($this->globalSearchCategories($search)))->toContain('annotated articles')
        ->and(array_unique($search->filter(Selectors::GLOBAL_SEARCH_RESULT_LINK)->each(fn (Crawler $link): string => mb_substr((string) $link->attr('href'), 0, 24))))->toBe(['http://localhost/search/']);
});

it('renders no results panel for a provider answering nothing at all', function (): void {
    $tester = $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'search-custom']);

    expect($this->globalSearchCategories($tester->set('search', 'maps')->render()->crawler()))->toBe(['Shelf' => ['Shelf of maps']])
        ->and($tester->set('search', ShelfGlobalSearchProvider::SILENT_TERM)->render()->crawler()->filter(Selectors::GLOBAL_SEARCH_RESULTS))->toHaveCount(0);
});

it('translates the title and the detail values a provider hands it as messages, leaving the detail labels as keys, a numeric one included', function (): void {
    $search = $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'search-custom'])->set('search', ShelfGlobalSearchProvider::CATALOGUE_TERM)->render()->crawler();

    expect($search->filter(Selectors::GLOBAL_SEARCH_RESULT_HEADING)->text())->toBe('Shelf of catalogue (translated)')
        ->and($search->filter('dt')->each(fn (Crawler $label): string => $label->text()))->toBe(['Count:', '2024:'])
        ->and($search->filter('dd')->each(fn (Crawler $value): string => $value->text()))->toBe(['2 words (translated)', 'Year']);
});

it("renders Filament's positions at the start and the end of its live root, on the page and on its own live re-render", function (): void {
    $page = $this->visit('/render-hooks/hooked-page')->filter(Selectors::GLOBAL_SEARCH);
    $rerendered = $this->createLiveComponent(GlobalSearch::class, ['panelId' => 'render-hooks'])->refresh()->render()->crawler();

    expect(RenderHooksPanelProvider::markersAround($page, Selectors::GLOBAL_SEARCH_CONTROLLER))->toBe(['panels::global-search.start', Selectors::GLOBAL_SEARCH_CONTROLLER, 'panels::global-search.end'])
        ->and(RenderHooksPanelProvider::markers($rerendered))->toBe(['panels::global-search.start', 'panels::global-search.end']);
});

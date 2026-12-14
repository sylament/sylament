<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Panels\GlobalSearch\GlobalSearchResult;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('renders its actions as small links, and shows only the visible ones', function (): void {
    $result = new GlobalSearchResult(title: 'Moon', url: '/moon', actions: [
        Action::make('open')->url('/open'),
        Action::make('archive')->url('/archive')->hidden(),
    ]);

    expect(array_map(fn(Action $action): array => [$action->getName(), $this->renderViewComponent($action)->filter(SupportSelectors::SMALL_LINK)->count()], array_values($result->getVisibleActions())))->toBe([['open', 1]])
        ->and($this->renderViewComponent(Action::make('open')->url('/open'))->filter(SupportSelectors::SMALL_LINK))->toHaveCount(0);
});

it('labels its details when they are a map, and never when they are a list', function (): void {
    expect(new GlobalSearchResult(title: 'Moon', url: '/moon', details: ['Author' => 'Ada'])->hasDetailLabels())->toBeTrue()
        ->and(new GlobalSearchResult(title: 'Moon', url: '/moon', details: ['Ada'])->hasDetailLabels())->toBeFalse();
});

it('refuses an action that neither opens a url nor dispatches an event, since the search mounts no action', function (Action $action): void {
    expect(fn(): GlobalSearchResult => new GlobalSearchResult(title: 'Moon', url: '/moon', actions: [$action]))
        ->toThrow(LogicException::class, 'The global search result action [archive] needs a url() or a dispatch(): the search mounts no action.');
})->with([
    'a plain action' => fn(): Action => Action::make('archive'),
    'a link' => fn(): Action => Action::make('archive')->link(),
    'a click handler of the page' => fn(): Action => Action::make('archive')->action(fn(): null => null),
]);

it('accepts an action that opens a url, dispatches an event or runs a client click handler or closes, and never evaluates its url', function (Action $action): void {
    expect(new GlobalSearchResult(title: 'Moon', url: '/moon', actions: [$action])->actions)->toHaveCount(1);
})->with([
    'a url' => fn(): Action => Action::make('archive')->url('/archive'),
    'a url closure, never called' => fn(): Action => Action::make('archive')->url(fn(): never => throw new RuntimeException('read the record')),
    'an event' => fn(): Action => Action::make('archive')->dispatch('archive-clicked'),
    'a client click handler' => fn(): Action => Action::make('archive')->action('window.open()'),
    'a close' => fn(): Action => Action::make('archive')->close(),
    'no live click handler' => fn(): Action => Action::make('archive')->liveComponentClickHandlerEnabled(false),
]);

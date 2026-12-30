<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tests\Fixtures\Actions\DefaultUrlHost;
use Sylament\Tests\Fixtures\Actions\Selectors;

it('links to its url, in a new tab when told either way, in place of a live click', function (Closure $look, string $selector): void {
    $link = $this->renderViewComponent($look(Action::make('orders')->url('/orders')));

    expect($link)->toContainElement('a[href="/orders"]:not([target])' . Selectors::TRIGGER . $selector)
        ->and($link->filter(Selectors::LIVE_CLICK))->toHaveCount(0)
        ->and($this->renderViewComponent($look(Action::make('orders')->url('/orders', shouldOpenInNewTab: true))))
        ->toContainElement('a[href="/orders"][target="_blank"]' . $selector)
        ->and($this->renderViewComponent($look(Action::make('orders')->url('/orders')->openUrlInNewTab())))
        ->toContainElement('a[href="/orders"][target="_blank"]' . $selector);
})->with('trigger looks');

it('draws the button of an action without a url in place of a link to a url a browser would run', function (Closure $look, string $selector): void {
    $refused = $this->renderViewComponent($look(Action::make('website')->url(static fn(): string => 'javascript:alert(1)')));

    expect($refused)->toContainElement('button' . Selectors::TRIGGER . Selectors::LIVE_CLICK . $selector)
        ->and($refused->filter('a'))->toHaveCount(0);
})->with('trigger looks');

it('links to a page, a mailbox and a phone number, and to no other scheme', function (string $url, bool $isLinked): void {
    expect($this->renderViewComponent(Action::make('contact')->url($url))->filter('a')->extract(['href']))->toBe($isLinked ? [$url] : []);
})->with([
    'a page of another site' => ['https://example.com/contact', true],
    'a mailbox' => ['mailto:ada@example.com', true],
    'a phone number' => ['tel:+15550100', true],
    'a text message' => ['sms:+15550100', false],
]);

it('renders its link without the url when disabled, so neither a click nor the keyboard follows it', function (Closure $look, string $selector): void {
    $disabled = $this->renderViewComponent($look(Action::make('orders')->url('/orders')->disabled()));

    expect($disabled)->toContainElement('a[aria-disabled="true"]:not([href])' . Selectors::TRIGGER . $selector)
        ->and($disabled->filter('a[href]'))->toHaveCount(0);
})->with('trigger looks');

it('opens its modal rather than its url only when told it has one, not for modal content alone', function (): void {
    $modal = $this->renderViewComponent(Action::make('orders')->url('/orders')->modal());

    expect($modal)->toContainElement('button' . Selectors::TRIGGER, 'Orders')
        ->and($modal->filter('a[href]'))->toHaveCount(0)
        ->and($this->renderViewComponent(Action::make('orders')->url('/orders')->modalHeading('Orders')))
        ->toContainElement('a[href="/orders"]' . Selectors::TRIGGER, 'Orders');
});

it('links to the url its host gives it by name, unless it has one of its own that can be linked to, an empty one or a modal', function (): void {
    $modal = $this->renderViewComponent(Action::make('orders')->modal()->liveComponent(new DefaultUrlHost()));

    expect($this->renderViewComponent(Action::make('orders')->liveComponent(new DefaultUrlHost())))
        ->toContainElement('a[href="/orders"]' . Selectors::TRIGGER, 'Orders')
        ->and($this->renderViewComponent(Action::make('orders')->url('/archive')->liveComponent(new DefaultUrlHost())))
        ->toContainElement('a[href="/archive"]' . Selectors::TRIGGER, 'Orders')
        ->and($this->renderViewComponent(Action::make('orders')->url('javascript:alert(1)')->liveComponent(new DefaultUrlHost())))
        ->toContainElement('a[href="/orders"]' . Selectors::TRIGGER, 'Orders')
        ->and($this->renderViewComponent(Action::make('orders')->url('')->liveComponent(new DefaultUrlHost())))
        ->toContainElement('button' . Selectors::TRIGGER . Selectors::LIVE_CLICK, 'Orders')
        ->and($this->renderViewComponent(Action::make('drafts')->liveComponent(new DefaultUrlHost())))
        ->toContainElement('button' . Selectors::TRIGGER . Selectors::LIVE_CLICK, 'Drafts')
        ->and($modal)->toContainElement('button' . Selectors::TRIGGER, 'Orders')
        ->and($modal->filter('a[href]'))->toHaveCount(0);
});

it('draws the button of an action without a url when the url its host gives it would run a script', function (): void {
    $refused = $this->renderViewComponent(Action::make('script')->liveComponent(new DefaultUrlHost()));

    expect($refused)->toContainElement('button' . Selectors::TRIGGER . Selectors::LIVE_CLICK, 'Script')
        ->and($refused->filter('a'))->toHaveCount(0);
});

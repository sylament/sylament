<?php

declare(strict_types=1);

use Sylament\Notifications\Delivery\SessionNotifications;
use Sylament\Notifications\Notification;
use Sylament\Support\Enums\Alignment;
use Sylament\Support\Enums\VerticalAlignment;
use Sylament\Tests\Fixtures\Notifications\NotificationsPageController;
use Sylament\Tests\Fixtures\Notifications\Selectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

it('renders a polite live region that takes the toasts a live request delivers', function (): void {
    $this->startSessionRequest();

    expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
        ->toContainElement(Selectors::STACK_RECEIVING_TOASTS);
});

it('aligns the stack to the right unless given an alignment, as an enum or its value', function (): void {
    $this->startSessionRequest();

    expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
        ->toContainElement(Selectors::aligned('right'))
        ->and($this->renderTwigComponent('SylamentNotifications:Notifications', ['alignment' => Alignment::Center])->crawler())
        ->toContainElement(Selectors::aligned('center'))
        ->and($this->renderTwigComponent('SylamentNotifications:Notifications', ['alignment' => 'left'])->crawler())
        ->toContainElement(Selectors::aligned('left'));
});

it('starts the stack at the top unless given a vertical alignment, as an enum or its value', function (): void {
    $this->startSessionRequest();

    expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
        ->toContainElement(Selectors::verticallyAligned('start'))
        ->and($this->renderTwigComponent('SylamentNotifications:Notifications', ['verticalAlignment' => VerticalAlignment::End])->crawler())
        ->toContainElement(Selectors::verticallyAligned('end'))
        ->and($this->renderTwigComponent('SylamentNotifications:Notifications', ['verticalAlignment' => 'center'])->crawler())
        ->toContainElement(Selectors::verticallyAligned('center'));
});

it('renders the toasts sent before the page renders, once however often the page renders the stack', function (): void {
    $page = $this->visit(NotificationsPageController::URL);

    expect($page->filter(Selectors::STACK . ' ' . Selectors::TITLE)->each(fn(Crawler $title): string => $title->text()))->toBe(['Welcome']);
});

it("leaves the toasts to the stack when a layout loops over every flash type before it", function (): void {
    $this->startSessionRequest();
    Notification::make()->title('Saved')->send();

    $twig = $this::getContainer()->get('twig');
    assert($twig instanceof Environment);
    $twig->createTemplate('{% for type, messages in app.flashes %}{% endfor %}')->render();

    expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
        ->toContainElement(Selectors::TITLE, 'Saved');
});

it('renders an empty stack on a request with no session', function (): void {
    $this->startSessionlessRequest();

    expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
        ->toContainElement(Selectors::STACK)
        ->not->toContainElement(Selectors::TOAST);
});

it("leaves a cookieless first visit's session unbuilt while rendering an empty stack", function (): void {
    $request = $this->startLazySessionRequest();

    expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
        ->toContainElement(Selectors::STACK)
        ->not->toContainElement(Selectors::TOAST)
        ->and($request->hasSession(true))->toBeFalse();
});

it('starts the session of a visitor who holds a session cookie', function (): void {
    $request = $this->startLazySessionRequest('previous-visit');

    $this->renderTwigComponent('SylamentNotifications:Notifications');

    expect($request->hasSession(true))->toBeTrue();
});

it('renders an empty stack on a route marked stateless and keeps the pending toasts for the next page', function (): void {
    $visitId = bin2hex(random_bytes(8));
    $previousVisit = $this->startSessionRequest($this->createSessionFromFactory($visitId));
    Notification::make()->title('Saved')->send();
    $previousVisit->save();
    $this->endRequest();

    $this->startLazySessionRequest($visitId, stateless: true);
    $stack = $this->renderTwigComponent('SylamentNotifications:Notifications')->crawler();
    $this->endRequest();

    $nextVisit = $this->createSessionFromFactory($visitId);
    $pending = array_column($this->notificationsBag($nextVisit)->peek(SessionNotifications::KEY), 'title');
    $nextVisit->invalidate();

    expect($stack)
        ->toContainElement(Selectors::STACK)
        ->not->toContainElement(Selectors::TOAST)
        ->and($pending)->toBe(['Saved']);
});

<?php

declare(strict_types=1);

use Sylament\Notifications\Delivery\SessionNotifications;
use Sylament\Tests\Fixtures\Notifications\NotificationsPageController;
use Sylament\Tests\Fixtures\Notifications\NotifyingHost;
use Sylament\Tests\Fixtures\Notifications\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it('hands the stack the toasts a live action sends in its own response, once', function (): void {
    $tester = $this->createLiveComponent(NotifyingHost::class)->call('save');
    $toasts = $this->deliveredToasts($tester);

    expect($toasts->filter(Selectors::TITLE)->each(fn(Crawler $title): string => $title->text()))->toBe(['Saved', 'Synced'])
        ->and($toasts->filter(Selectors::TOAST)->last())->not->toContainElement(Selectors::ICON) // each make() is a fresh notification, and only the first set a status
        ->and($this->deliveredToasts($tester->refresh()))->not->toContainElement(Selectors::TOAST);
});

it("keeps a redirecting action's toast for the page it lands on", function (): void {
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent(NotifyingHost::class, client: $client)
        ->call('saveAndLeave')
        ->assertRedirect(NotificationsPageController::URL);

    expect($client->followRedirect())->toContainElement(Selectors::STACK . ' ' . Selectors::TITLE, 'Saved');
});

it('flashes a title message as its translated text and shows it after a redirect', function (): void {
    $client = $this::getContainer()->get('test.client');

    $this->createLiveComponent(NotifyingHost::class, client: $client)
        ->call('saveTranslatedAndLeave')
        ->assertRedirect(NotificationsPageController::URL);

    expect(array_column($this->notificationsBag($client->getRequest()->getSession())->peek(SessionNotifications::KEY), 'title'))->toBe(['Saved from the catalogue'])
        ->and($client->followRedirect())->toContainElement(Selectors::STACK . ' ' . Selectors::TITLE, 'Saved from the catalogue');
});

it('hands a toast sent while the host renders to the next response', function (): void {
    $tester = $this->createLiveComponent(NotifyingHost::class, ['notifiesWhileRendering' => true]);

    expect($this->deliveredToasts($tester))->not->toContainElement(Selectors::TOAST)
        ->and($this->deliveredToasts($tester->refresh()))->toContainElement(Selectors::TITLE, 'Rendered');
});

it('hands a live toast to the event whether or not a stack listens, and leaves no copy for the next page', function (): void {
    $client = $this::getContainer()->get('test.client');
    $tester = $this->createLiveComponent(NotifyingHost::class, client: $client)->call('save');

    expect($this->deliveredToasts($tester)->filter(Selectors::TITLE)->each(fn(Crawler $title): string => $title->text()))->toBe(['Saved', 'Synced'])
        ->and($this->notificationsBag($client->getRequest()->getSession())->peek(SessionNotifications::KEY))->toBe([])
        ->and($this->visit(NotificationsPageController::URL, client: $client)->filter(Selectors::STACK . ' ' . Selectors::TITLE)->each(fn(Crawler $title): string => $title->text()))->toBe(['Welcome']);
});

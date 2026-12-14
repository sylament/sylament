<?php

declare(strict_types=1);

use Sylament\Notifications\Delivery\SessionNotifications;
use Sylament\Notifications\Notification;
use Sylament\Tests\Fixtures\Notifications\Selectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Session\SessionBagInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

it("skips a flashed entry that is not a toast's array and delivers the rest", function (): void {
    $flashBag = $this->notificationsBag($this->startSessionRequest());
    $flashBag->add(SessionNotifications::KEY, 'Saved');
    $flashBag->add(SessionNotifications::KEY, ['Saved']);
    Notification::make()->title('Kept')->send();

    $stack = $this->renderTwigComponent('SylamentNotifications:Notifications')->crawler();

    expect($stack->filter(Selectors::TITLE)->each(fn(Crawler $title): string => $title->text()))->toBe(['Kept']);
});

it('refuses a session whose notifications bag is not a flash bag, naming its class', function (): void {
    $bag = $this->createStub(SessionBagInterface::class);
    $session = $this->createStub(SessionInterface::class);
    $session->method('getBag')->willReturn($bag);
    $this->startSessionRequest($session);

    expect(fn(): Notification => Notification::make()->title('Saved')->send())
        ->toThrow(LogicException::class, sprintf('Notifications need the session bag "sylament_notifications" to be a flash bag, got "%s".', $bag::class));
});

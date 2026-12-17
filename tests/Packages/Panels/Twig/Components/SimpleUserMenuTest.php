<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Panels\SignInDesk\NamedUser;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

it("holds a signed-in user's menu in a simple page's strip as a live root under its panel's home path, where its items' actions run", function (): void {
    $client = $this::getContainer()->get('test.client');
    assert($client instanceof KernelBrowser);
    $client->loginUser(new User('ada'));

    $menu = $this->visit('/plain-desk/simple', $client)->filter(Selectors::LIVE_SIMPLE_USER_MENU);
    $url = (string) $menu->attr('data-live-url-value');

    $client->request('POST', $url . '/mountAction', ['data' => json_encode(['props' => $this::liveProps($menu), 'args' => ['name' => 'ping']], JSON_THROW_ON_ERROR)], server: [
        'HTTP_ACCEPT' => 'application/vnd.live-component+html',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);

    expect($url)->toBe('/plain-desk/_live/SylamentPanels:SimpleUserMenu')
        ->and($menu->filter('.sy-pa-user-menu .sy-dropdown-header-label')->text())->toBe('ada')
        ->and($menu->filter('.sy-pa-user-menu .sy-dropdown-item[data-live-name-param="ping"]')->text())->toBe('Ping')
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['ping']);
});

it('keeps the place and the look the menu was drawn with when it renders again on a live request', function (): void {
    $client = $this::getContainer()->get('test.client');
    assert($client instanceof KernelBrowser);
    $client->loginUser(new NamedUser('grace@example.com', 'Grace Hopper', 'https://cdn.example.com/grace.png'));

    $menu = $this->visit('/user-menu-sidebar', $client)->filter('.sy-pa-sidebar-footer ' . Selectors::LIVE_USER_MENU);
    $url = (string) $menu->attr('data-live-url-value');

    $client->request('POST', $url . '/mountAction', ['data' => json_encode(['props' => $this::liveProps($menu), 'args' => ['name' => 'wipe']], JSON_THROW_ON_ERROR)], server: [
        'HTTP_ACCEPT' => 'application/vnd.live-component+html',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);

    $look = static fn(Crawler $render): array => [
        $render->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu')->attr('data-sylament--support--dropdown-placement-value'),
        $render->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu')->attr('data-sylament--support--dropdown-teleport-value'),
        $render->filter('.sy-pa-user-menu-trigger-text')->text(),
        $render->filter(SupportSelectors::THEME_SWITCHER)->count(),
    ];

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($look(new Crawler((string) $client->getResponse()->getContent(), 'http://localhost' . $url)))->toBe($look($menu))
        ->and($look($menu))->toBe(['top-start', 'true', 'Grace Hopper', 1]);
});

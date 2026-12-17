<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

beforeEach(function (): void {
    $this->signedIn = function (string $uri = '/plain-desk'): Crawler {
        $client = $this::getContainer()->get('test.client');
        assert($client instanceof KernelBrowser);

        $this->client = $client;
        $client->loginUser(new User('ada'));

        return $client->request('GET', $uri)->filter(Selectors::LIVE_USER_MENU);
    };

    $this->replay = function (KernelBrowser $client, string $url, Crawler $host, string $action, array $args = []): Crawler {
        $client->request('POST', $url . '/' . $action, ['data' => json_encode(['props' => $this::liveProps($host), 'args' => $args], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        return new Crawler((string) $client->getResponse()->getContent(), 'http://localhost' . $url);
    };
});

it("runs an item's action on a live request of the menu that drew it, for the signed-in user alone and never for a hidden item", function (): void {
    $menu = ($this->signedIn)();
    $url = (string) $menu->attr('data-live-url-value');
    $mount = function (KernelBrowser $client, string $name) use ($url, $menu): array {
        ($this->replay)($client, $url, $menu, 'mountAction', ['name' => $name]);

        return $this::getContainer()->get(HookLog::class)->hooks;
    };

    expect($url)->toBe('/plain-desk/_live/SylamentPanels:SimpleUserMenu')
        ->and($mount($this->client, 'ping'))->toBe(['ping'])
        ->and($mount($this->client, 'secret'))->toBe([])
        ->and($mount($this::getContainer()->get('test.client'), 'ping'))->toBe([]);
});

it("opens an item's confirmation in the modals inside the menu's own live root, wherever the menu is drawn, and runs the item once it is confirmed", function (string $uri, string $around): void {
    $menu = ($this->signedIn)($uri);
    $url = (string) $menu->attr('data-live-url-value');

    $opened = ($this->replay)($this->client, $url, $menu, 'mountAction', ['name' => 'wipe']);

    expect($menu->closest($around))->not->toBeNull()
        ->and($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($opened->filter(Selectors::LIVE_USER_MENU . ' [id$="-w-wipe"]'))->toHaveCount(1)
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

    ($this->replay)($this->client, $url, $opened->filter(Selectors::LIVE_USER_MENU), 'callMountedAction');

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['wipe']);
})->with([
    'the topbar' => ['/plain-desk', '.sy-pa-topbar-end'],
    "the sidebar's footer" => ['/user-menu-sidebar', '.sy-pa-sidebar-footer'],
    "a simple page's strip" => ['/plain-desk/simple', '.sy-pa-simple-layout-header'],
]);

it("mounts the menu's own copy of an action the panel holds, so a request's arguments never reach the next on the same kernel", function (): void {
    $menu = ($this->signedIn)();
    $url = (string) $menu->attr('data-live-url-value');
    $this->client->disableReboot();

    ($this->replay)($this->client, $url, $menu, 'mountAction', ['name' => 'ping', 'arguments' => ['note' => 'first']]);
    ($this->replay)($this->client, $url, $menu, 'mountAction', ['name' => 'ping']);

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['ping {"note":"first"}', 'ping']);
});

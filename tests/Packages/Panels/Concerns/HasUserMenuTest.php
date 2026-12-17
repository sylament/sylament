<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

beforeEach(function (): void {
    $this->signedIn = function (string $root, string $uri = '/plain-desk'): Crawler {
        $client = $this::getContainer()->get('test.client');
        assert($client instanceof KernelBrowser);

        $this->client = $client;
        $client->loginUser(new User('ada'));

        return $client->request('GET', $uri)->filter($root);
    };

    $this->replay = function (KernelBrowser $client, string $url, Crawler $host, string $action, array $args = []): Crawler {
        $client->request('POST', $url . '/' . $action, ['data' => json_encode(['props' => $this::liveProps($host), 'args' => $args], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        return new Crawler((string) $client->getResponse()->getContent(), 'http://localhost' . $url);
    };
});

it("runs an item's action on a live request of the topbar that drew it, for the signed-in user alone and never for a hidden item", function (): void {
    $topbar = ($this->signedIn)(Selectors::LIVE_TOPBAR);
    $url = (string) $topbar->attr('data-live-url-value');
    $mount = function (KernelBrowser $client, string $name) use ($url, $topbar): array {
        ($this->replay)($client, $url, $topbar, 'mountAction', ['name' => $name]);

        return $this::getContainer()->get(HookLog::class)->hooks;
    };

    expect($url)->toStartWith('/plain-desk/_live/')
        ->and($mount($this->client, 'ping'))->toBe(['ping'])
        ->and($mount($this->client, 'secret'))->toBe([])
        ->and($mount($this::getContainer()->get('test.client'), 'ping'))->toBe([]);
});

it("opens an item's confirmation in the modals of the live host it is mounted on, whether that host draws the menu or not, and runs the item once it is confirmed", function (string $root, string $uri): void {
    $host = ($this->signedIn)($root, $uri);
    $url = (string) $host->attr('data-live-url-value');

    $opened = ($this->replay)($this->client, $url, $host, 'mountAction', ['name' => 'wipe']);

    expect($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($opened->filter('[id$="-w-wipe"]'))->toHaveCount(1)
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

    ($this->replay)($this->client, $url, $opened, 'callMountedAction');

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['wipe']);
})->with([
    'the live topbar, which draws it' => [Selectors::LIVE_TOPBAR, '/plain-desk'],
    'the live sidebar, which does not' => [Selectors::LIVE_SIDEBAR, '/plain-desk'],
    "a simple page's strip menu" => [Selectors::LIVE_SIMPLE_USER_MENU, '/plain-desk/simple'],
]);

it("mounts the host's own copy of an action the panel holds, so a request's arguments never reach the next on the same kernel", function (): void {
    $topbar = ($this->signedIn)(Selectors::LIVE_TOPBAR);
    $url = (string) $topbar->attr('data-live-url-value');
    $this->client->disableReboot();

    ($this->replay)($this->client, $url, $topbar, 'mountAction', ['name' => 'ping', 'arguments' => ['note' => 'first']]);
    ($this->replay)($this->client, $url, $topbar, 'mountAction', ['name' => 'ping']);

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['ping {"note":"first"}', 'ping']);
});

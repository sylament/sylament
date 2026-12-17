<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

it("holds a signed-in user's menu in a simple page's strip as a live root under the page's path, where its items' actions run", function (): void {
    $client = $this::getContainer()->get('test.client');
    assert($client instanceof KernelBrowser);
    $client->loginUser(new User('ada'));

    $menu = $this->visit('/plain-desk/simple', $client)->filter('.sy-pa-simple-layout-header [data-live-name-value="SylamentPanels:SimpleUserMenu"]');
    $url = (string) $menu->attr('data-live-url-value');

    $client->request('POST', $url . '/mountAction', ['data' => json_encode(['props' => $this::liveProps($menu), 'args' => ['name' => 'ping']], JSON_THROW_ON_ERROR)], server: [
        'HTTP_ACCEPT' => 'application/vnd.live-component+html',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);

    expect($url)->toStartWith('/plain-desk/simple/_live/')
        ->and($menu->filter('.sy-pa-user-menu .sy-dropdown-header-label')->text())->toBe('ada')
        ->and($menu->filter('.sy-pa-user-menu .sy-dropdown-item[data-live-name-param="ping"]')->text())->toBe('Ping')
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['ping']);
});

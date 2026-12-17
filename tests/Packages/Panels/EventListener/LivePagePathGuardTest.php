<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\GatedDesk\LedgerPage;
use Sylament\Tests\Fixtures\Panels\GatedDesk\OpenPage;
use Sylament\Tests\Fixtures\Panels\GatedDesk\VaultPage;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/*
 * Every request goes through a client, as a browser's would, and every live request replays the props a page load
 * handed out, so each answer is the one the firewall, the guard and UX give a captured page.
 */

/**
 * The live URL and props the page's root carries for the client, signed in as the user when one is given.
 *
 * @return array{url: string, props: array<string, mixed>}
 */
$load = function (KernelBrowser $client, string $page, ?User $user = null): array {
    if ($user instanceof User) {
        $client->loginUser($user);
    }

    $markup = $this->visit($page, $client);

    return [
        'url' => (string) $markup->filter(Selectors::PAGE . TablesSelectors::LIVE_PROPS)->attr('data-live-url-value'),
        'props' => $this::renderedLiveProps($markup),
    ];
};

/**
 * Posts the props to the URL as UX's `fetch` does, and answers the status.
 *
 * @param array<string, mixed> $props
 */
$post = static function (KernelBrowser $client, string $url, array $props): int {
    $client->request('POST', $url, ['data' => json_encode(['props' => $props], JSON_THROW_ON_ERROR)], server: [
        'HTTP_ACCEPT' => 'application/vnd.live-component+html',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);

    return $client->getResponse()->getStatusCode();
};

$admin = static fn(): User => new User('ada@example.com', ['ROLE_ADMIN']);

it('refuses an anonymous live request at the firewall under the page path', function () use ($load, $post, $admin): void {
    $ledger = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/ledger-page', $admin());

    expect($post($this::getContainer()->get('test.client'), $ledger['url'] . '/ping', $ledger['props']))->toBe(401);
});

it('runs the action for the admitted user', function () use ($load, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/gated-desk/ledger-page', $admin());

    expect($ledger['url'])->toBe('/gated-desk/ledger-page/_live/' . LedgerPage::getComponentName())
        ->and($post($client, $ledger['url'] . '/ping', $ledger['props']))->toBe(200)
        ->and($client->getResponse()->getContent())->toContain('pinged by ada@example.com');
});

it('refuses the props on UX’s own route', function () use ($load, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/gated-desk/ledger-page', $admin());

    expect($post($client, '/_components/' . LedgerPage::getComponentName() . '/ping', $ledger['props']))->toBe(404)
        ->and($client->getResponse()->getContent())->not->toContain('pinged by');
});

it('refuses the props under another page’s path', function () use ($load, $post, $admin): void {
    $ledger = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/ledger-page', $admin());
    $guest = $this::getContainer()->get('test.client');
    $open = $load->call($this, $guest, '/gated-desk/open-page');

    expect($post($guest, '/gated-desk/open-page/_live/' . LedgerPage::getComponentName() . '/ping', $ledger['props']))->toBe(404)
        ->and($guest->getResponse()->getContent())->not->toContain('pinged by')
        ->and($post($guest, '/gated-desk/open-page/_live/' . OpenPage::getComponentName() . '/ping', $open['props']))->toBe(200);
});

it('holds a page rule for its live requests', function () use ($load, $post, $admin): void {
    $vault = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/vault-page', new User('root@example.com', ['ROLE_SUPER']));
    $client = $this::getContainer()->get('test.client');
    $client->loginUser($admin());

    expect($vault['url'])->toBe('/gated-desk/vault-page/_live/' . VaultPage::getComponentName())
        ->and($post($client, $vault['url'] . '/ping', $vault['props']))->toBe(403);
});

it('runs a guest page’s live request under its own public rule', function () use ($load, $post): void {
    $client = $this::getContainer()->get('test.client');
    $open = $load->call($this, $client, '/gated-desk/open-page');

    expect($post($client, $open['url'] . '/ping', $open['props']))->toBe(200)
        ->and($client->getResponse()->getContent())->toContain('pinged by nobody')
        ->and($open['url'])->toBe('/gated-desk/open-page/_live/' . OpenPage::getComponentName());
});

it('refuses a live request without a stamp', function () use ($load, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/gated-desk/ledger-page', $admin());
    $props = $ledger['props'];

    expect($props['@attributes'] ?? null)->toHaveKey('data-sy-page');

    unset($props['@attributes']['data-sy-page']);

    expect($post($client, $ledger['url'] . '/ping', $props))->toBe(404)
        ->and($client->getResponse()->getContent())->not->toContain('pinged by');
});

it('refuses a live request whose path differs from its stamped page path under an import prefix', function () use ($load, $post): void {
    $this::bootKernel(['environment' => 'prefixed_panel_routes']);
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/en/gated-desk/ledger-page');

    expect($ledger['url'])->toBe('/en/gated-desk/ledger-page/_live/' . LedgerPage::getComponentName())
        ->and($post($client, '/en/en/gated-desk/ledger-page/_live/' . LedgerPage::getComponentName() . '/ping', $ledger['props']))->toBe(404)
        ->and($post($client, $ledger['url'] . '/ping', $ledger['props']))->toBe(200)
        ->and($client->getResponse()->getContent())->toContain('pinged by nobody');
});

it('reads the stamp of a live GET from its query, ahead of UX refusing the method a page does not take', function () use ($load, $admin): void {
    $ledger = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/ledger-page', $admin());
    $guest = $this::getContainer()->get('test.client');
    $open = $load->call($this, $guest, '/gated-desk/open-page');
    $get = static function (string $url, array $props) use ($guest): int {
        $guest->request('GET', $url . '?' . http_build_query(['props' => json_encode($props, JSON_THROW_ON_ERROR)]), server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        return $guest->getResponse()->getStatusCode();
    };

    expect($get('/gated-desk/open-page/_live/' . LedgerPage::getComponentName(), $ledger['props']))->toBe(404)
        ->and($get($open['url'], $open['props']))->toBe(405);
});

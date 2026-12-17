<?php

declare(strict_types=1);

use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\GatedDesk\LedgerPage;
use Sylament\Tests\Fixtures\Panels\GatedDesk\SearchWriteFailureListener;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Sylament\Tests\Fixtures\Tables\TablePageController;

it('writes the live URL under the page path', function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->loginUser(new User('ada@example.com', ['ROLE_ADMIN']));

    $page = $this->visit('/gated-desk/ledger-page', $client);

    expect($page->filter(Selectors::PAGE . TablesSelectors::LIVE_PROPS)->attr('data-live-url-value'))->toBe('/gated-desk/ledger-page/_live/' . LedgerPage::getComponentName())
        ->and($page->filter('[data-sy-page]'))->toHaveCount(0);
});

it('writes the live URL under an import prefix', function (string $environment, string $path): void {
    $this::bootKernel(['environment' => $environment]);

    $page = $this->visit($path);

    expect($page->filter(Selectors::PAGE . TablesSelectors::LIVE_PROPS)->attr('data-live-url-value'))->toBe($path . '/_live/' . LedgerPage::getComponentName());
})->with([
    'a prefix' => ['prefixed_panel_routes', '/en/gated-desk/ledger-page'],
    'a localized prefix' => ['localized_panel_routes', '/fr/gated-desk/ledger-page'],
]);

it('forgets the page path after the request that set it', function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();
    $context = $this::getContainer()->get('router')->getContext();

    $page = $this->visit('/gated-desk/open-page', $client);
    $afterPage = $context->hasParameter(PanelRouteLoader::LIVE_PREFIX);
    $table = $this->visit(TablePageController::url('Tables:AlignedColumnsTable'), $client);

    expect($page->filter(Selectors::PAGE . TablesSelectors::LIVE_PROPS)->attr('data-live-url-value'))->toStartWith('/gated-desk/open-page/_live/')
        ->and($afterPage)->toBeFalse()
        ->and($table->filter(TablesSelectors::LIVE_PROPS)->attr('data-live-url-value'))->toBe('/_components/Tables:AlignedColumnsTable')
        ->and($context->getParameter(PanelRouteLoader::LIVE_PREFIX))->toBeNull();
});

it('puts the page’s prefix back for an error page when the root element of its global search fails to write', function (): void {
    $client = $this::getContainer()->get('test.client');

    $client->request('GET', '/gated-desk/open-page?' . SearchWriteFailureListener::QUERY . '=1');
    $tally = $client->getCrawler()->filter('[data-live-name-value="Panels:TallyCounter"]');
    $url = (string) $tally->attr('data-live-url-value');
    $client->request('POST', $url . '/increment', ['data' => json_encode(['props' => $this::liveProps($tally)], JSON_THROW_ON_ERROR)], server: [
        'HTTP_ACCEPT' => 'application/vnd.live-component+html',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);

    expect($url)->toBe('/gated-desk/open-page/_live/Panels:TallyCounter')
        ->and($client->getResponse()->getStatusCode())->toBe(200)
        ->and($client->getCrawler())->toContainElement('.fixture-tally', 'Tallied 1');
});

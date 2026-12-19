<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

it('refuses a resource page whose resource refuses viewAny, on the load and on a live request', function (): void {
    $client = $this::getContainer()->get('test.client');
    expect($client)->toBeInstanceOf(KernelBrowser::class);

    // The dossier voter grants viewAny on the dossier class to ROLE_EDITOR alone.
    $editor = new User('ada', ['ROLE_EDITOR']);
    $reader = new User('bob');

    $client->loginUser($editor);
    $page = $this->visit('/authorization-desk/listed-dossiers', client: $client);

    $client->loginUser($reader);
    $client->request('GET', '/authorization-desk/listed-dossiers');
    $load = $client->getResponse()->getStatusCode();

    $client->request('POST', (string) $page->filter(Selectors::PAGE)->attr('data-live-url-value'), ['data' => json_encode(['props' => $this->renderedLiveProps($page)], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

    expect($load)->toBe(403)
        ->and($client->getResponse()->getStatusCode())->toBe(403);
});

<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

it('refuses to name a panel for a host built without the container', function (): void {
    expect(fn (): ?string => new NotesPage()->getPanelId())->toThrow(LogicException::class, '[' . NotesPage::class . '] was built without the container, so it knows no panel');
});

it("answers a live request of a panel on domains only on one of them, a hop between two of its domains included", function (): void {
    $onHost = function (string $host): KernelBrowser {
        $client = $this::getContainer()->get('test.client');
        assert($client instanceof KernelBrowser);
        $client->setServerParameter('HTTP_HOST', $host);

        return $client;
    };

    expect($this->createLiveComponent(NotesPage::class, ['panelId' => 'routing-domains'], client: $onHost('b.routing.test'))->refresh()->render()->crawler())->toContainElement(Selectors::PAGE_HEADING, 'Notes Page')
        ->and($this->createLiveComponent(NotesPage::class, ['panelId' => 'routing-domains'], client: $onHost('A.routing.test'))->refresh()->render()->crawler())->toContainElement(Selectors::PAGE_HEADING, 'Notes Page')
        ->and(fn (): mixed => $this->createLiveComponent(NotesPage::class, ['panelId' => 'routing-domains'], client: $onHost('localhost'))->refresh())
        ->toThrow(NotFoundHttpException::class, 'Panel "routing-domains" is not served on host "localhost".');
});

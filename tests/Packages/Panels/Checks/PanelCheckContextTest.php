<?php

declare(strict_types=1);

use Sylament\Panels\Checks\RequestAccess;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\SourceUnavailable;
use Sylament\Tests\Fixtures\Panels\Checks\SecurityCheckContext;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Routing\Route;

it('reads the panels before the routes, so a provider that throws is one failure and never also a routing one', function (): void {
    $project = WorkerDirectory::path() . '/storage/panel-check-context';
    $this->writeCheckProject($project);
    $context = $this::panelCheckContext($project, panelRegistry: new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            throw new RuntimeException('The admin provider is broken.');
        }
    }]));

    expect(fn() => $context->getRoutes())->toThrow(SourceUnavailable::class, 'The panels could not be built: The admin provider is broken.');
});

describe('request access', function (): void {
    it('reads the firewall and the first rule that match a request', function (string $method, string $path, string $firewall, ?array $attributes): void {
        $access = SecurityCheckContext::of($this::getContainer())->getRequestAccess($method, $path);

        expect($access)->toBeInstanceOf(RequestAccess::class)
            ->and($access->firewall)->toBe($firewall)
            ->and($access->isSecured)->toBeTrue()
            ->and($access->attributes)->toBe($attributes);
    })->with([
        'the public login page' => ['GET', '/signin-desk/login', 'signin_desk', ['PUBLIC_ACCESS']],
        'a page under the first prefix rule' => ['GET', '/signin-desk/secure', 'signin_desk', ['IS_AUTHENTICATED_FULLY']],
        'a page under a panel-wide rule' => ['GET', '/gated-desk/ledger-page', 'main', ['ROLE_ADMIN']],
        'a live request of that page' => ['POST', '/gated-desk/ledger-page/_live/component/get', 'main', ['ROLE_ADMIN']],
        'a path no rule covers' => ['GET', '/nobody-covers-this', 'main', null],
    ]);

    it('answers null where the kernel wires no security', function (): void {
        expect(SecurityCheckContext::of($this::getContainer(), withSecurity: false)->getRequestAccess('GET', '/gated-desk/ledger-page'))->toBeNull();
    });

    it('answers a guest question per rule', function (string $path, ?bool $open): void {
        expect(SecurityCheckContext::of($this::getContainer())->getRequestAccess('GET', $path)?->isOpenToGuests())->toBe($open);
    })->with([
        'public' => ['/signin-desk/login', true],
        'unruled' => ['/nobody-covers-this', true],
        'a role' => ['/gated-desk/ledger-page', false],
        'an authentication level' => ['/signin-desk/secure', false],
    ]);

    it('fills the placeholders of a route with their defaults or a sample the requirements accept', function (): void {
        $context = SecurityCheckContext::of($this::getContainer());

        expect($context->getSamplePath(new Route('/gardens/{record}/edit')))->toBe('/gardens/1/edit')
            ->and($context->getSamplePath(new Route('/{_live_component}/{_live_action}', ['_live_action' => 'get'])))->toBe('/1/get')
            ->and($context->getSamplePath(new Route('/gardens/{record}', requirements: ['record' => '[a-z]+'])))->toBeNull();
    });
});

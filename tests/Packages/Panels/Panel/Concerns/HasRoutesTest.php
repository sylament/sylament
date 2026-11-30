<?php

declare(strict_types=1);

use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Panels\Selectors;

it("serves the panel's pages under its path", function (): void {
    expect($this->visit('/panel-routing/settings')->filter(Selectors::PAGE_HEADING)->text())->toBe('Slugged Settings Page');
});

it('refuses a domain that is no literal host, naming the provider-constructor route for a per-environment one', function (string $domain): void {
    expect(fn (): Panel => Panel::make()->id('routing-literal')->domains(['admin.routing.test', $domain]))->toThrow(
        LogicException::class,
        sprintf('The domain "%s" of panel "routing-literal" is no literal host: give the host alone, without a scheme, a port, a path or a placeholder. For a domain that differs per environment, inject the value into the panel provider\'s constructor', $domain),
    );
})->with([
    'a container parameter' => ['%routing.admin_domain%'],
    'a route placeholder' => ['{tenant}.routing.test'],
    'a port' => ['admin.routing.test:8000'],
    'a scheme' => ['https://admin.routing.test'],
    'a path' => ['admin.routing.test/admin'],
    'a trailing newline' => ["admin.routing.test\n"],
]);

it('takes any host a request can name, an underscore or an IP address included', function (): void {
    expect(Panel::make()->id('routing-hosts')->domains(['my_app.routing.test', '127.0.0.1'])->getDomains())->toBe(['my_app.routing.test', '127.0.0.1']);
});

it('refuses a domain that is no literal host before the panel has an id', function (): void {
    expect(fn (): Panel => Panel::make()->domain('admin.routing.test:8000'))->toThrow(LogicException::class, 'The domain "admin.routing.test:8000" is no literal host: give the host alone');
});

describe('route names and URLs', function (): void {
    it('names a route without a domain segment for a panel on no domain or one', function (): void {
        $panels = $this::getContainer()->get(PanelRegistry::class);

        expect($panels->get('panel-routing')?->route('pages.settings'))->toBe('http://localhost/panel-routing/settings')
            ->and($panels->get('routing-host')?->generateRouteName('pages.dashboard'))->toBe('sylament.routing-host.pages.dashboard')
            ->and($panels->get('routing-host')?->route('pages.dashboard', absolute: false))->toBe('//host.routing.test/routing-host');
    });

    it("names a two-domain panel's routes after its first domain without a request", function (): void {
        $domains = $this::getContainer()->get(PanelRegistry::class)->get('routing-domains');

        expect($domains?->generateRouteName('pages.dashboard'))->toBe('sylament.routing-domains.a.routing.test.pages.dashboard')
            ->and($domains?->route('reports', ['year' => 2026]))->toBe('http://a.routing.test/routing-domains/reports/2026');
    });

    it("names a two-domain panel's routes after the request's host when it is one of its domains, and after its first domain from another panel's host", function (string $uri, string $route, string $link): void {
        $report = $this->visit($uri);

        expect($report)->toContainElement('.route', $route)
            ->and($report->filter('a')->attr('href'))->toBe($link);
    })->with([
        'its first domain' => ['http://a.routing.test/routing-domains/reports/2026', 'sylament.routing-domains.a.routing.test.reports', '/routing-domains'],
        'its second domain' => ['http://b.routing.test/routing-domains/reports/2026', 'sylament.routing-domains.b.routing.test.reports', '/routing-domains'],
        "another panel's host" => ['http://host.routing.test/routing-host/reports/2026', 'sylament.routing-host.reports', '//a.routing.test/routing-domains'],
    ]);

    it("renders a two-domain panel's page on its second domain with its links on that domain", function (): void {
        $articles = $this->visit('http://b.routing.test/routing-domains/articles');

        expect($articles->filter(Selectors::ACTIVE_NAVIGATION_ITEM)->attr('href'))->toBe('/routing-domains/articles')
            ->and($articles->filter(Selectors::NAVIGATION . ' a[href="/routing-domains"]'))->toHaveCount(1);
    });

    it("answers a panel's URL with its home route when no page sits at its root, else with that page's or its own route's there", function (): void {
        $panels = $this::getContainer()->get(PanelRegistry::class);

        expect($panels->get('routing-home')?->getUrl())->toBe('http://localhost/routing-home')
            ->and($panels->get('panel-routing')?->getUrl())->toBe('http://localhost/panel-routing')
            ->and($panels->get('routing-root')?->getUrl())->toBe('http://localhost/routing-root');
    });

    it("redirects a panel to its first navigation item's URL, else to the panel's URL, and nowhere when that item has no URL", function (): void {
        $panels = $this::getContainer()->get(PanelRegistry::class);

        expect($panels->get('routing-home')?->getRedirectUrl())->toBe('/routing-home/notes-page')
            ->and($panels->get('routing-empty')?->getRedirectUrl())->toBe('http://localhost/routing-empty')
            ->and($panels->get('routing-parent')?->getRedirectUrl())->toBeNull();
    });
});

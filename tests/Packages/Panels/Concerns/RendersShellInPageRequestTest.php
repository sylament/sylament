<?php

declare(strict_types=1);

use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Twig\Error\RuntimeError;

describe('the page request', function (): void {
    it("refreshes in the request of the page it was rendered on, keeping the page's item and group active and an item that reads the main request's route", function (): void {
        $request = Request::create('/panel-live-shell/publishing-desk');
        $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
        $this::getContainer()->get('request_stack')->push($request);

        $sidebar = $this->createLiveComponent('SylamentPanels:LiveSidebar');
        $active = fn(Crawler $render): array => [
            $render->filter(Selectors::ACTIVE_NAVIGATION_ITEM)->each(fn(Crawler $item): string => $item->text()),
            $render->filter(Selectors::NAVIGATION_GROUP . SupportSelectors::ACTIVE)->each(fn(Crawler $group): ?string => $group->attr('data-group-label')),
        ];
        $expected = [['Main desk', 'Publishing desk'], [null, 'Desk']];

        expect($active($sidebar->render()->crawler()))->toBe($expected)
            ->and($active($sidebar->refresh()->render()->crawler()))->toBe($expected);
    });

    it('draws the panel and the page of the request it renders in, whatever panel or page its mount data names', function (): void {
        $active = function (array $data): array {
            $request = Request::create('/panel-live-shell/publishing-desk');
            $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
            $this::getContainer()->get('request_stack')->push($request);

            return $this->createLiveComponent('SylamentPanels:LiveSidebar', $data)->refresh()->render()->crawler()->filter(Selectors::ACTIVE_NAVIGATION_ITEM)->each(fn(Crawler $item): string => $item->text());
        };

        expect($active(['panelId' => 'shell']))->toBe(['Main desk', 'Publishing desk'])
            ->and($active(['pageUri' => '/elsewhere']))->toBe(['Main desk', 'Publishing desk']);
    });

    it('refuses to render outside a request a panel serves, rather than draw another panel', function (): void {
        expect(fn(): mixed => $this->renderTwigComponent('SylamentPanels:LiveSidebar'))
            ->toThrow(RuntimeError::class, 'renders the live shell of the panel serving the request, and this request is served by none');
    });
});

describe('the override check', function (): void {
    it("refreshes an application's override that extends the shipped template, or prints the attributes on its one root behind comments", function (): void {
        $this::bootKernel(['environment' => 'live_shell_kept_overrides']);
        $request = Request::create('/shell/shelf');
        $request->attributes->set('_sylament_panel', 'shell');
        $this::getContainer()->get('request_stack')->push($request);

        $sidebar = $this->createLiveComponent('SylamentPanels:LiveSidebar');
        $topbar = $this->createLiveComponent('SylamentPanels:LiveTopbar');
        $rendered = [$sidebar->render()->crawler(), $topbar->render()->crawler()];
        $refreshed = [$sidebar->refresh()->render()->crawler(), $topbar->refresh()->render()->crawler()];

        foreach ([$rendered, $refreshed] as [$sidebarRender, $topbarRender]) {
            expect($sidebarRender)->toContainElement(Selectors::LIVE_SIDEBAR . ' .fixture-override', 'Shelf')
                ->and($topbarRender->filter(Selectors::LIVE_TOPBAR . '.fixture-override'))->toHaveCount(1);
        }
    });

    it("refuses an application's override whose output is not one root printing the attributes, naming the override", function (string $environment, string $problem): void {
        $this::bootKernel(['environment' => 'live_shell_' . $environment]);
        $request = Request::create('/shell/shelf');
        $request->attributes->set('_sylament_panel', 'shell');
        $this::getContainer()->get('request_stack')->push($request);
        $this::getContainer()->get('router')->getContext()->setParameter(PanelRouteLoader::LIVE_PREFIX, 'shell/shelf/_live');

        $override = dirname(__DIR__, 3) . '/Fixtures/templates_overrides_live_shell/' . $environment . '/components/SylamentPanels/Sidebar.html.twig';

        expect(fn(): mixed => $this->renderTwigComponent('SylamentPanels:LiveSidebar'))->toThrow(function (RuntimeError $error) use ($problem, $override): void {
            expect($error->getMessage())->toStartWith(sprintf('The "SylamentPanels:Sidebar" component cannot be refreshed by "SylamentPanels:LiveSidebar": %s. Render one root element that prints {{ attributes }}, and nothing but whitespace or comments around it ("%s")', $problem, $override))
                ->and($error->getSourceContext()?->getName())->toBe('components/SylamentPanels/Sidebar.html.twig');
        });
    })->with([
        'a root without the attributes' => ['unprinted_attributes', "its root <aside> does not print the component's attributes"],
        'the attributes on an inner element' => ['inner_attributes', "its root <div> does not print the component's attributes"],
        'a script after the root' => ['trailing_script', 'it renders 2 root nodes (<aside>, <script>)'],
        'text after the root' => ['trailing_text', 'it renders 2 root nodes (<aside>, text "Shelved by the application")'],
        'nothing but a comment' => ['no_root', 'it renders no root element'],
    ]);
});

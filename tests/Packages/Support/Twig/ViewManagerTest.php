<?php

declare(strict_types=1);

use Sylament\Support\Evaluation\Invoker;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\TemplateRenderer;
use Sylament\Support\Twig\ViewManager;
use Sylament\Tests\Fixtures\Support\PanelRenderHooks;
use Sylament\Tests\Fixtures\Support\SupportRenderHooks;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Markup;

describe('registration', function (): void {
    it("renders an app-wide hook a provider registers, its closure using the provider's constructor service", function (): void {
        $view = $this::getContainer()->get(ViewManager::class);

        expect(new Crawler((string) $view->renderHook('fixture::greeting')))->toContainElement('p.fixture-greeting', 'Hello');
    });

    it('asks every provider once, however often hooks render, and keeps their hooks across a kernel reset', function (): void {
        $view = $this::getContainer()->get(ViewManager::class);
        $provider = $this::getContainer()->get(SupportRenderHooks::class);
        $resetter = $this::getContainer()->get('services_resetter');

        expect($provider->calls)->toBe(0);

        $view->renderHook('fixture::greeting');
        $view->hasRenderHook('fixture::scoped');

        assert($resetter instanceof ResetInterface);
        $resetter->reset();

        expect(new Crawler((string) $view->renderHook('fixture::greeting')))->toContainElement('p.fixture-greeting', 'Hello')
            ->and($provider->calls)->toBe(1);
    });

    it('asks every provider again after one throws, rather than render without the hooks it left unregistered', function (): void {
        $container = $this::getContainer();
        $failing = new class extends RenderHookProvider {
            public int $calls = 0;

            public function renderHooks(ViewManager $view): void
            {
                $view->registerRenderHook('fixture::partial', static fn (): string => '<p>before the failure</p>');

                if (++$this->calls === 1) {
                    throw new RuntimeException('The provider failed.');
                }

                $view->registerRenderHook('fixture::partial', static fn (): string => '<p>after the failure</p>');
            }
        };
        $view = new ViewManager(
            providers: [$failing],
            invoker: $container->get(Invoker::class),
            templateRenderer: $container->get(TemplateRenderer::class),
            currentRenderHooks: new PanelRenderHooks(),
        );

        expect(fn (): Markup => $view->renderHook('fixture::partial'))->toThrow(RuntimeException::class, 'The provider failed.');

        expect(new Crawler((string) $view->renderHook('fixture::partial'))->filter('p')->each(static fn (Crawler $item): string => $item->text()))
            ->toBe(['before the failure', 'after the failure']);
    });

    it('refuses a registration outside a provider, naming both routes', function (): void {
        expect(fn (): Crawler => $this->visit('/_tests/support/register-render-hook'))
            ->toThrow(LogicException::class, "The render hook [fixture::request] was registered outside a RenderHookProvider: register an app-wide hook in a RenderHookProvider's renderHooks(), or one panel's through Panel::renderHook()");
    });
});

describe('rendering', function (): void {
    it("renders, in order, the app-wide hooks of the global scope, the current panel's, then each passed scope's app-wide and panel hooks, a hook under two scopes once", function (): void {
        $container = $this::getContainer();
        $view = new ViewManager(
            providers: [$container->get(SupportRenderHooks::class)],
            invoker: $container->get(Invoker::class),
            templateRenderer: $container->get(TemplateRenderer::class),
            currentRenderHooks: new PanelRenderHooks([
                'fixture::order' => [
                    '' => [0 => static fn (): string => '<li>panel</li>'],
                    'fixture-scope-a' => [1 => static fn (): string => '<li>panel scoped</li>'],
                    'fixture-scope-b' => [1 => static fn (): string => '<li>panel scoped</li>'],
                ],
            ]),
        );

        $items = new Crawler((string) $view->renderHook('fixture::order', scopes: ['fixture-scope-a', 'fixture-scope-b']))
            ->filter('li')->each(static fn (Crawler $item): string => $item->text());

        expect($items)->toBe(['app-wide', 'panel', 'app-wide scoped', 'panel scoped']);
    });

    it("answers whether a hook renders for the passed scopes, from the app-wide hooks and the current panel's", function (): void {
        $container = $this::getContainer();
        $view = new ViewManager(
            providers: [$container->get(SupportRenderHooks::class)],
            invoker: $container->get(Invoker::class),
            templateRenderer: $container->get(TemplateRenderer::class),
            currentRenderHooks: new PanelRenderHooks([
                'fixture::panel' => ['fixture-scope-b' => [0 => static fn (): string => '<p>panel</p>']],
            ]),
        );

        expect($view->hasRenderHook('fixture::scoped'))->toBeFalse()
            ->and($view->hasRenderHook('fixture::scoped', scopes: 'fixture-scope-b'))->toBeFalse()
            ->and($view->hasRenderHook('fixture::scoped', scopes: ['fixture-scope-b', 'fixture-scope-a']))->toBeTrue()
            ->and($view->hasRenderHook('fixture::panel', scopes: 'fixture-scope-a'))->toBeFalse()
            ->and($view->hasRenderHook('fixture::panel', scopes: 'fixture-scope-b'))->toBeTrue()
            ->and($view->hasRenderHook('fixture::unregistered'))->toBeFalse();
    });

    it('hands a hook the data and the scopes it renders for', function (): void {
        $view = $this::getContainer()->get(ViewManager::class);

        expect(new Crawler((string) $view->renderHook('fixture::data', scopes: 'fixture-scope-a', data: ['name' => 'Ada'])))
            ->toContainElement('p.fixture-data', '{"data":{"name":"Ada"},"scopes":["fixture-scope-a"]}');
    });

    it('renders a returned string as HTML, a Markup, a Template, and nothing for null', function (): void {
        $view = $this::getContainer()->get(ViewManager::class);

        $returns = new Crawler((string) $view->renderHook('fixture::returns'))
            ->filter('p.fixture-return')->each(static fn (Crawler $item): string => $item->text());

        expect($returns)->toBe(['string', 'markup', 'template']);
    });

    it('refuses a hook that returns anything else, naming the hook', function (): void {
        $view = $this::getContainer()->get(ViewManager::class);

        expect(fn (): string => (string) $view->renderHook('fixture::invalid'))
            ->toThrow(LogicException::class, 'The render hook [fixture::invalid] returned int');
    });
});

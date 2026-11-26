<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\Template;
use Sylament\Support\Twig\ViewManager;
use Twig\Markup;

use function Sylament\Support\template;

/**
 * The support area's app-wide hooks, each under a `fixture::` name no shipped template renders, and how often the
 * manager asked for them.
 */
final class SupportRenderHooks extends RenderHookProvider
{
    public private(set) int $calls = 0;

    public function __construct(
        private readonly Greeter $greeter,
    ) {
    }

    public function renderHooks(ViewManager $view): void
    {
        $this->calls++;

        $view->registerRenderHook('fixture::greeting', fn (): string => '<p class="fixture-greeting">' . $this->greeter->greet() . '</p>');

        $view->registerRenderHook('fixture::data', static fn (array $data, array $scopes): string => '<p class="fixture-data">' . htmlspecialchars(json_encode(['data' => $data, 'scopes' => $scopes], JSON_THROW_ON_ERROR)) . '</p>');

        $view->registerRenderHook('fixture::returns', static fn (): string => '<p class="fixture-return">string</p>');
        $view->registerRenderHook('fixture::returns', static fn (): Markup => new Markup('<p class="fixture-return">markup</p>', 'UTF-8'));
        $view->registerRenderHook('fixture::returns', static fn (): Template => template('@Fixtures/support/render-hook-return.html.twig', ['returned' => 'template']));
        $view->registerRenderHook('fixture::returns', static fn (): null => null);

        $view->registerRenderHook('fixture::invalid', static fn (): int => 42);

        $view->registerRenderHook('fixture::scoped', static fn (): string => '<p class="fixture-scoped">scoped</p>', scopes: 'fixture-scope-a');

        $view->registerRenderHook('fixture::order', static fn (): string => '<li>app-wide</li>');
        $view->registerRenderHook('fixture::order', static fn (): string => '<li>app-wide scoped</li>', scopes: ['fixture-scope-a', 'fixture-scope-b']);
    }
}

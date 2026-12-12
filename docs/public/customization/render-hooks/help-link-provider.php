<?php

declare(strict_types=1);

namespace App\Twig;

use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\Template;
use Sylament\Support\Twig\ViewManager;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

use function Sylament\Support\template;

final class HelpLinkRenderHookProvider extends RenderHookProvider
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            fn(): Template => template('render-hooks/help-link.html.twig', [
                'url' => $this->urlGenerator->generate('app_help'),
            ]),
        );
    }
}

return HelpLinkRenderHookProvider::class;

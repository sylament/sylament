<?php

declare(strict_types=1);

namespace App\Twig;

use App\Settings\SiteSettings;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\Template;
use Sylament\Support\Twig\ViewManager;

use function Sylament\Support\template;

final class SiteAnnouncementRenderHookProvider extends RenderHookProvider
{
    public function __construct(
        private readonly SiteSettings $settings,
    ) {}

    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(
            PanelsRenderHook::CONTENT_START,
            function (): ?Template {
                $announcement = $this->settings->announcement();

                if ($announcement === null) {
                    return null;
                }

                return template('render-hooks/announcement.html.twig', [
                    'message' => $announcement,
                ]);
            },
        );
    }
}

return SiteAnnouncementRenderHookProvider::class;

<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Components;

use LogicException;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Panels\Concerns\BelongsToPanel;
use Sylament\Panels\Concerns\HasUserMenu;
use Sylament\Panels\Panel;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * The user menu a simple page's strip holds for a signed-in user, live so its items' actions run on it.
 */
#[AsLiveComponent(
    name: 'SylamentPanels:SimpleUserMenu',
    template: '@SylamentPanels/components/SimpleUserMenu/index.html.twig',
    route: SylamentPanelsBundle::LIVE_ROUTE,
)]
class SimpleUserMenu implements InteractsWithActions, InteractsWithSchemas
{
    use BelongsToPanel;
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasUserMenu;

    /**
     * @internal
     */
    #[PostMount]
    public function postMountPanel(): void
    {
        $this->panelId = $this->getBelongingPanel()->get()?->getId() ?? throw new LogicException(sprintf('[%s] renders the user menu of the panel serving the request, and this request is served by none: render it from a panel page.', static::class));
    }

    /**
     * The host builds no schema of its own: the schemas it holds are its mounted actions'.
     *
     * @return array<string>
     */
    public function schemas(): array
    {
        return [];
    }

    /**
     * Filament's gate on the theme switcher, `hasDarkMode() && ! isDarkModeForced() && hasThemeSwitcher()`.
     *
     * @internal
     */
    public function hasThemeSwitcher(): bool
    {
        $panel = $this->getMenuPanel();

        return $panel->hasDarkMode() && ! $panel->isDarkModeForced() && $panel->hasThemeSwitcher();
    }

    /**
     * @internal
     */
    public function getDefaultThemeMode(): string
    {
        return $this->getMenuPanel()->getDefaultThemeMode()->value;
    }

    private function getMenuPanel(): Panel
    {
        return $this->getBelongingPanel()->get() ?? throw new LogicException(sprintf('[%s] belongs to no panel.', static::class));
    }
}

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
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * The user menu of a signed-in user, live so its items' actions run on it: `UserMenu` renders as it wherever it is
 * drawn, in the topbar, the sidebar's footer or a simple page's strip, handing it its own props.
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
    #[LiveProp]
    public bool $hasThemeSwitcher = true;

    /**
     * @internal
     */
    #[LiveProp]
    public string $defaultThemeMode = 'system';

    /**
     * @internal
     */
    #[LiveProp]
    public string $position = 'topbar';

    /**
     * @internal
     */
    #[LiveProp]
    public string $placement = 'bottom-end';

    /**
     * @internal
     */
    #[LiveProp]
    public bool $teleport = false;

    /**
     * The attributes the caller handed `UserMenu`, which its dropdown prints.
     *
     * @var array<string, scalar|null>
     *
     * @internal
     */
    #[LiveProp]
    public array $menuAttributes = [];

    /**
     * @internal
     */
    public function mount(): void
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
     * The panel whose home path the menu posts under.
     *
     * @internal
     */
    public function getPanel(): Panel
    {
        return $this->getBelongingPanel()->get() ?? throw new LogicException(sprintf('[%s] belongs to no panel.', static::class));
    }
}

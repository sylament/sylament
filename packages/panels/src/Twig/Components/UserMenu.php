<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Components;

use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\CurrentPanel;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\ComponentStack;

/**
 * The user menu's dropdown, which for a signed-in user renders as `SimpleUserMenu`, the live host its items' actions run
 * on, and inside it lists that host's actions.
 *
 * @internal the tag and its props are the promise, this class is how it finds its host
 */
#[AsTwigComponent(
    name: 'SylamentPanels:UserMenu',
    template: '@SylamentPanels/components/UserMenu/index.html.twig',
)]
class UserMenu
{
    public bool $hasThemeSwitcher = true;

    public string $defaultThemeMode = 'system';

    public string $position = 'topbar';

    public string $placement = 'bottom-end';

    public bool $teleport = false;

    public function __construct(
        #[Autowire(service: 'ux.twig_component.component_stack')]
        private readonly ComponentStack $componentStack,
        private readonly CurrentPanel $currentPanel,
        private readonly CurrentUser $currentUser,
    ) {}

    /**
     * The live user menu the menu renders in, whose actions its items are, or null when the nearest action host is
     * another or there is none.
     *
     * @internal
     */
    public function getLiveComponent(): ?SimpleUserMenu
    {
        foreach ($this->componentStack as $mounted) {
            $component = $mounted->getComponent();

            if ($component instanceof InteractsWithActions) {
                return $component instanceof SimpleUserMenu ? $component : null;
            }
        }

        return null;
    }

    /**
     * Whether the menu renders as its live host, for a signed-in user of a panel whose menu is on, unless it already
     * renders inside its host.
     *
     * @internal
     */
    public function rendersLiveHost(): bool
    {
        return $this->currentPanel->get()?->hasUserMenu() === true
            && $this->currentUser->getUser() instanceof UserInterface
            && !$this->getLiveComponent() instanceof SimpleUserMenu;
    }
}

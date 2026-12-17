<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Components;

use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\ComponentStack;

/**
 * The user menu's dropdown, whose account half lists the actions of the live host that draws it.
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
    ) {}

    /**
     * The live topbar, sidebar or simple user menu the menu renders in, whose actions its items are, or null when the
     * nearest action host is none of them or there is none.
     *
     * @internal
     */
    public function getLiveComponent(): Topbar|Sidebar|SimpleUserMenu|null
    {
        foreach ($this->componentStack as $mounted) {
            $component = $mounted->getComponent();

            if ($component instanceof InteractsWithActions) {
                return ($component instanceof Topbar || $component instanceof Sidebar || $component instanceof SimpleUserMenu) ? $component : null;
            }
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Extension;

use LogicException;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\EventListener\LivePagePathListener;
use Sylament\Panels\Panel;
use Symfony\Component\Security\Core\User\UserInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
class PanelExtension extends AbstractExtension
{
    public function __construct(
        private readonly CurrentPanel $currentPanel,
        private readonly CurrentUser $currentUser,
        private readonly LivePagePathListener $pagePaths,
    ) {}

    /**
     * @return array<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('sy_current_panel', $this->currentPanel->get(...)),
            new TwigFunction('sy_current_page_path', $this->pagePaths->getCurrentPagePath(...)),
            new TwigFunction('sy_current_user', $this->currentUser->getUser(...)),
            new TwigFunction('sy_user_name', $this->currentUser->getName(...)),
            new TwigFunction('sy_user_avatar_url', fn(UserInterface $user, ?Panel $panel = null): string => $this->currentUser->getAvatarUrl($user, $panel ?? $this->currentPanel->get() ?? throw new LogicException('The user avatar needs a panel: render it inside one.'))),
            new TwigFunction('sy_logout_form', $this->currentUser->getLogoutForm(...)),
        ];
    }
}

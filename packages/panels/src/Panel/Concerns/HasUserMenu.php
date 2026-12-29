<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Twig\PanelsIconAlias;
use Sylament\Support\Components\Concerns\HasIconManager;
use Symfony\Component\Translation\TranslatableMessage;

trait HasUserMenu
{
    use HasIconManager;

    private const string USER_LOGOUT_MENU_ITEM_TEMPLATE = '@SylamentPanels/partials/UserMenu/Logout.html.twig';

    protected UserMenuPosition|Closure|null $userMenuPosition = null;

    protected bool|Closure $hasUserMenu = true;

    /**
     * @var array<int, array<int|string, Action|Closure>>
     */
    protected array $userMenuItemGroups = [];

    public function userMenu(bool|Closure $condition = true, UserMenuPosition|Closure|null $position = null): static
    {
        $this->hasUserMenu = $condition;
        $this->userMenuPosition = $position;

        return $this;
    }

    /**
     * @param array<int|string, Action|Closure>|array<int, array<int|string, Action|Closure>> $items
     */
    public function userMenuItems(array $items): static
    {
        if ($items === []) {
            return $this;
        }

        $registrationGroups = $this->splitUserMenuRegistrationGroups($items);

        if ($registrationGroups !== null) {
            foreach ($registrationGroups as $group) {
                $this->userMenuItemGroups[] = $group;
            }

            return $this;
        }

        $items = $this->assertUserMenuItems($items);

        if ($this->userMenuItemGroups === []) {
            $this->userMenuItemGroups[] = $items;

            return $this;
        }

        $lastIndex = array_key_last($this->userMenuItemGroups);

        $this->userMenuItemGroups[$lastIndex] = [
            ...$this->userMenuItemGroups[$lastIndex],
            ...$items,
        ];

        return $this;
    }

    /**
     * @param array<mixed> $items
     *
     * @return list<array<int|string, Action|Closure>>|null
     */
    protected function splitUserMenuRegistrationGroups(array $items): ?array
    {
        if (! array_is_list($items) || $items === []) {
            return null;
        }

        $groups = [];

        foreach ($items as $entry) {
            if (! is_array($entry)) {
                return null;
            }

            $groups[] = $this->assertUserMenuItems($entry);
        }

        return $groups;
    }

    public function hasMultipleUserMenuItemGroups(): bool
    {
        return count($this->userMenuItemGroups) > 1;
    }

    /**
     * @return list<array<string, Action>>
     */
    public function getUserMenuItemGroups(): array
    {
        $groups = [];

        foreach ($this->userMenuItemGroups as $group) {
            $actions = [];

            foreach ($group as $key => $item) {
                if ($item instanceof Action) {
                    $actions[$item->getName()] = $item->getName() === 'logout' ? $this->getUserLogoutMenuItem($item) : $item;

                    continue;
                }

                if (in_array($key, ['profile', 'account'], true)) {
                    $actions['profile'] = $this->getUserProfileMenuItem($item);

                    continue;
                }

                if ($key === 'logout') {
                    $actions['logout'] = $this->getUserLogoutMenuItem($item);

                    continue;
                }

                $action = $this->evaluate($item);

                if (! $action instanceof Action) {
                    throw new LogicException(sprintf('The user menu item "%s" is no %s: a closure there returns one.', $key, Action::class));
                }

                $actions[$action->getName()] = $action->getName() === 'logout' ? $this->getUserLogoutMenuItem($action) : $action;
            }

            $groups[] = $actions;
        }

        $isRegistered = static fn(string $name): bool => array_any($groups, static fn(array $group): bool => array_key_exists($name, $group));

        if (! $isRegistered('profile')) {
            $groups[0] = ['profile' => $this->getUserProfileMenuItem()] + ($groups[0] ?? []);
        }

        if (! $isRegistered('logout')) {
            $groups[count($groups) - 1] += ['logout' => $this->getUserLogoutMenuItem()];
        }

        return $groups;
    }

    public function hasUserMenu(): bool
    {
        return (bool) $this->evaluate($this->hasUserMenu);
    }

    public function getUserMenuPosition(): UserMenuPosition
    {
        return $this->evaluate($this->userMenuPosition) ?? ($this->hasTopbar() ? UserMenuPosition::Topbar : UserMenuPosition::Sidebar);
    }

    protected function getUserProfileMenuItem(Action|Closure|null $item = null): Action
    {
        $user = $this->currentUser?->getUser();

        $action = Action::make('profile')
            ->label($user !== null ? $this->currentUser->getName($user) : null)
            ->icon($this->resolveIcon(PanelsIconAlias::USER_MENU_PROFILE_ITEM, 'heroicons:user-circle'))
            ->url($this->getProfileUrl())
            ->sort(-1);

        return $this->resolveUserMenuDefaultItem($item, $action);
    }

    protected function getUserLogoutMenuItem(Action|Closure|null $item = null): Action
    {
        $logoutForm = $this->currentUser?->getLogoutForm();

        $action = Action::make('logout')
            ->label(new TranslatableMessage('layout.actions.logout.label', [], 'sylament-panels'))
            ->icon($this->resolveIcon(PanelsIconAlias::USER_MENU_LOGOUT_BUTTON, 'heroicons:arrow-left-end-on-rectangle'))
            ->url($logoutForm['action'] ?? null)
            ->template(self::USER_LOGOUT_MENU_ITEM_TEMPLATE)
            ->visible($logoutForm !== null)
            ->sort(PHP_INT_MAX);

        $resolved = $this->resolveUserMenuDefaultItem($item, $action);

        $this->assertUserLogoutMenuItem($resolved, isDefault: $resolved === $action, logoutForm: $logoutForm);

        return $resolved;
    }

    /**
     * @return array<string, Action>
     */
    public function getUserMenuItems(): array
    {
        $items = array_filter(array_merge(...$this->getUserMenuItemGroups()), static fn(Action $item): bool => $item->isVisible());

        uasort($items, static fn(Action $a, Action $b): int => $a->getSort() <=> $b->getSort());

        return $items;
    }

    /**
     * The default logout item's look posts the request firewall's logout form, and no other look, target, confirmation or
     * action a closure gives that item, or a clone of it that keeps the look, would ever take effect; any other action
     * named `logout` is the application's own sign-out and draws as it does, save a link to the panel's own logout
     * route, which takes only a `POST`, or to the firewall's logout path without the CSRF token its form posts. A link
     * whose query holds the token, as `getLogoutUrl()` answers it, signs out wherever that path takes a `GET`.
     *
     * @param array{action: string, fields: array<string, string>, csrf_field: string|null}|null $logoutForm
     *
     * @throws LogicException when the closure has the default item draw another look, name another URL, ask for a
     *     confirmation or run an action of its own, or when the item links to the panel's logout route or to the
     *     firewall's logout path without the token its form posts
     */
    private function assertUserLogoutMenuItem(Action $item, bool $isDefault, ?array $logoutForm): void
    {
        $url = $item->getUrl();
        $logoutPath = $logoutForm['action'] ?? null;

        if ($isDefault || $item->getTemplate() === self::USER_LOGOUT_MENU_ITEM_TEMPLATE) {
            if ($item->getTemplate() === self::USER_LOGOUT_MENU_ITEM_TEMPLATE && ! $item->hasAction() && ! $item->isConfirmationRequiredByCaller() && ($url === null || $url === $logoutPath)) {
                return;
            }

            throw new LogicException('The default user menu item "logout", or a clone of it, posts the firewall\'s logout form, so a closure under the "logout" key that changes it keeps the look that draws the form, the firewall\'s logout path, no confirmation and no action of its own: restyle it there with its label, icon, color, sort or visibility, or return an action of your own made with Action::make(\'logout\'), which replaces it and draws as it does.');
        }

        if ($url !== null && $this->isLogoutRouteUrl($url)) {
            throw new LogicException(sprintf('The user menu item "logout" links to its panel\'s logout route, %s, which takes only a POST, so the link never signs anyone out: keep the default item\'s look, which posts the firewall\'s logout form, and restyle it under the "logout" key with its label, icon, color, sort or visibility, or give an action of your own another sign-out URL.', $url));
        }

        if ($url !== null && $logoutForm !== null && $logoutForm['fields'] !== [] && $this->isFirewallLogoutUrl($url, $logoutForm['action']) && ! $this->hasQueryParameter($url, $logoutForm['csrf_field'])) {
            throw new LogicException(sprintf('The user menu item "logout" links to its firewall\'s logout path, %s, whose logout form posts the CSRF token the firewall checks, and the link sends none, so it never signs anyone out: keep the default item\'s look, which posts that form, and restyle it under the "logout" key with its label, icon, color, sort or visibility, or give an action of your own another sign-out URL.', $logoutForm['action']));
        }
    }

    private function isLogoutRouteUrl(string $url): bool
    {
        return $this->hasLogin() && $this->isSameLocation($url, $this->route('auth.logout'));
    }

    /**
     * The form's action is a path, so the host a link may name is read off the firewall's absolute logout URL.
     */
    private function isFirewallLogoutUrl(string $url, string $logoutPath): bool
    {
        return $this->isSameLocation($url, $this->currentUser?->getLogoutUrl() ?? $logoutPath);
    }

    /**
     * Whether a link leads to the path of another URL, however it spells it: on that URL's host or naming none,
     * percent-encoded or not, with a trailing slash, a query string or a fragment.
     */
    private function isSameLocation(string $url, string $target): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        $path = static fn(string $location): string => mb_rtrim(rawurldecode((string) parse_url($location, PHP_URL_PATH)), '/');

        return $path($url) === $path($target)
            && ($host === null || strcasecmp((string) $host, (string) parse_url($target, PHP_URL_HOST)) === 0);
    }

    private function hasQueryParameter(string $url, ?string $name): bool
    {
        $pairs = explode('&', (string) parse_url($url, PHP_URL_QUERY));

        return $name !== null && array_any($pairs, static fn(string $pair): bool => str_contains($pair, '=') && urldecode(mb_strstr($pair, '=', true) ?: '') === $name);
    }

    private function resolveUserMenuDefaultItem(Action|Closure|null $item, Action $default): Action
    {
        return $this->evaluate($item, ['action' => $default]) ?? $default;
    }

    /**
     * @param array<mixed> $items
     *
     * @return array<int|string, Action|Closure>
     */
    private function assertUserMenuItems(array $items): array
    {
        $checked = [];

        foreach ($items as $key => $item) {
            if (! $item instanceof Action && ! $item instanceof Closure) {
                throw new LogicException(sprintf('The user menu item "%s" is a %s: an item is an %s or a closure returning one, and a group is a list of them.', $key, get_debug_type($item), Action::class));
            }

            $checked[$key] = $item;
        }

        return $checked;
    }
}

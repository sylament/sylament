<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

beforeEach(function (): void {
    $this->deskPanel = function (string $id): Panel {
        $request = new Request(attributes: ['_sylament_panel' => $id], server: ['REQUEST_URI' => '/' . $id]);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this::getContainer()->get('request_stack')->push($request);

        $panel = $this::getContainer()->get(PanelRegistry::class)->get($id);
        assert($panel instanceof Panel);

        return $panel;
    };
});

it('puts the menu in the topbar, or in the sidebar of a panel without one, unless told where', function (): void {
    $panel = Panel::make();

    expect($panel->getUserMenuPosition())->toBe(UserMenuPosition::Topbar)
        ->and($panel->topbar(false)->getUserMenuPosition())->toBe(UserMenuPosition::Sidebar)
        ->and($panel->topbar()->userMenu(position: UserMenuPosition::Sidebar)->getUserMenuPosition())->toBe(UserMenuPosition::Sidebar)
        ->and($panel->userMenu(position: static fn(): UserMenuPosition => UserMenuPosition::Topbar)->getUserMenuPosition())->toBe(UserMenuPosition::Topbar);
});

it('puts the profile item first and the logout item last around the actions it is given, each under its own name', function (): void {
    $groups = Panel::make()->userMenuItems(['ledger' => Action::make('billing')->url('/billing')])->getUserMenuItemGroups();

    expect(array_map(array_keys(...), $groups))->toBe([['profile', 'billing', 'logout']])
        ->and($groups[0]['profile']->getSort())->toBe(-1)
        ->and($groups[0]['logout']->getSort())->toBe(PHP_INT_MAX);
});

it("links the user's name to the profile page a panel offers", function (): void {
    $panel = ($this->deskPanel)('account-desk');
    $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken(new Account('ada@example.com'), 'account_desk'));

    $profile = $panel->getUserMenuItems()['profile'];

    expect($profile->getLabel())->toBe('ada@example.com')
        ->and($profile->getUrl())->toBe('http://localhost/account-desk/profile');
});

it('reads a list of arrays as groups, the profile item opening the first and the logout item closing the last, and adds later items to the last group', function (): void {
    $panel = Panel::make()
        ->userMenuItems([[Action::make('billing')], [Action::make('help')]])
        ->userMenuItems([Action::make('status')]);

    expect($panel->hasMultipleUserMenuItemGroups())->toBeTrue()
        ->and(array_map(array_keys(...), $panel->getUserMenuItemGroups()))->toBe([['profile', 'billing'], ['help', 'status', 'logout']])
        ->and(Panel::make()->userMenuItems([Action::make('billing')])->hasMultipleUserMenuItemGroups())->toBeFalse();
});

it('lets the profile, account and logout keys restyle the default items, a closure receiving the default as $action', function (): void {
    $groups = Panel::make()->userMenuItems([
        'account' => static fn(Action $action): Action => $action->label('My account')->url('/me'),
        'logout' => static fn(Action $action): Action => $action->label('Leave'),
    ])->getUserMenuItemGroups();

    expect(array_keys($groups[0]))->toBe(['profile', 'logout'])
        ->and($groups[0]['profile']->getLabel())->toBe('My account')
        ->and($groups[0]['profile']->getUrl())->toBe('/me')
        ->and($groups[0]['logout']->getLabel())->toBe('Leave');
});

it('lists the visible items in the order of their sort, evaluating a closure for any other key', function (): void {
    $items = Panel::make()->userMenuItems([
        Action::make('late')->sort(9),
        Action::make('hidden')->visible(false),
        'early' => static fn(): Action => Action::make('early')->sort(-5),
    ])->getUserMenuItems();

    expect(array_keys($items))->toBe(['early', 'profile', 'late']);
});

it('refuses an item that is neither an action nor a closure, as in a list that mixes items and groups', function (): void {
    Panel::make()->userMenuItems([Action::make('billing'), [Action::make('help')]]);
})->throws(LogicException::class, 'The user menu item "1" is a array');

it('refuses a closure that returns no action', function (): void {
    Panel::make()->userMenuItems(['broken' => static fn(): ?Action => null])->getUserMenuItemGroups();
})->throws(LogicException::class, 'The user menu item "broken" is no');

it('falls back to the default item when a closure of a default key returns null', function (): void {
    $groups = Panel::make()->userMenuItems(['logout' => static fn(): ?Action => null])->getUserMenuItemGroups();

    expect($groups[0]['logout']->getLabel())->toBe('Sign out');
});

it("refuses the default logout item restyled by its closure so it could not post the firewall's logout form, naming the restriction", function (Closure $make): void {
    Panel::make()->userMenuItems($make())->getUserMenuItemGroups();
})->throws(LogicException::class, 'The default user menu item "logout", or a clone of it, posts the firewall\'s logout form')->with([
    'a button' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->button()]],
    'a link' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->link()]],
    'an icon button' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->iconButton()]],
    'the grouped look' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->grouped()]],
    'a URL of its own' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->url('/goodbye')]],
    'a confirmation' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->requiresConfirmation()]],
    'an action of its own' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->action(static fn(): null => null)]],
    'a clone of the default given a URL of its own' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->getClone()->url('/goodbye')]],
]);

it("refuses a logout item that links to its panel's logout route, which takes only a POST, naming the restriction", function (Closure $items): void {
    $panel = ($this->deskPanel)('signin-desk');

    $panel->userMenuItems($items($panel))->getUserMenuItemGroups();
})->throws(LogicException::class, 'The user menu item "logout" links to its panel\'s logout route')->with([
    'a clone of the default restyled by its closure' => [static fn(Panel $panel): array => ['logout' => static fn(Action $action): Action => $action->getClone()->button()]],
    "an action of the application's own given the panel's logout URL" => [static fn(Panel $panel): array => [Action::make('logout')->url($panel->getLogoutUrl())]],
    "an action of the application's own given the panel's logout URL by a closure under another key" => [static fn(Panel $panel): array => ['signout' => static fn(): Action => Action::make('logout')->url($panel->getLogoutUrl())]],
    'that route with a trailing slash' => [static fn(Panel $panel): array => [Action::make('logout')->url('/signin-desk/logout/')]],
]);

it("refuses a logout item that links to its firewall's logout path, another route than its panel's, without the CSRF token that path's form posts, naming the restriction", function (Closure $items): void {
    ($this->deskPanel)('exit-desk')->userMenuItems($items())->getUserMenuItemGroups();
})->throws(LogicException::class, 'The user menu item "logout" links to its firewall\'s logout path, /exit-desk/sign-out,')->with([
    'a clone of the default restyled as a button' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->getClone()->button()]],
    'a clone of the default restyled as a link' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->getClone()->link()]],
    "an action of the application's own given that path" => [static fn(): array => [Action::make('logout')->url('/exit-desk/sign-out')]],
    'the path as an absolute URL' => [static fn(): array => [Action::make('logout')->url('http://LOCALHOST/exit-desk/sign-out')]],
    'the path with a query string that holds no token' => [static fn(): array => [Action::make('logout')->url('/exit-desk/sign-out?from=menu')]],
    'the path with a trailing slash' => [static fn(): array => [Action::make('logout')->url('/exit-desk/sign-out/')]],
    'the path percent-encoded' => [static fn(): array => [Action::make('logout')->url('/exit-desk/sign%2Dout')]],
    'the path with an empty token' => [static fn(): array => [Action::make('logout')->url('/exit-desk/sign-out?_csrf_token=')]],
]);

it('refuses a link to a logout path that takes only a POST, the logout route of another panel on its firewall, though its query holds the token', function (): void {
    $panel = ($this->deskPanel)('verified-desk');

    $panel->userMenuItems([Action::make('logout')->url($panel->getLogoutUrl())])->getUserMenuItemGroups();
})->throws(LogicException::class, 'The user menu item "logout" links to its firewall\'s logout path, /account-desk/logout, where the GET of a link reaches no logout');

it("signs the user out through the link of the panel's logout URL, where the firewall's logout path takes a GET", function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();
    $client->loginUser(new InMemoryUser('ada', 'secret', ['ROLE_ADMIN']), 'exit_desk');
    $token = $client->request('GET', '/exit-desk')->filter('form[action="/exit-desk/sign-out"] input[type=hidden]')->attr('value');
    $client->request('GET', '/exit-desk/sign-out?' . http_build_query(['_csrf_token' => $token]), server: ['HTTP_REFERER' => 'http://localhost/exit-desk']);

    expect($client->getResponse()->isRedirect())->toBeTrue()
        ->and($client->getRequest()->getSession()->has('_security_exit_desk'))->toBeFalse();
});

it('takes a link that Turbo posts with the token to a logout path that takes only a POST', function (): void {
    $panel = ($this->deskPanel)('verified-desk');
    $action = Action::make('logout')->url($panel->getLogoutUrl())->extraAttributes(['data-turbo-method' => 'post']);

    expect(array_merge(...$panel->userMenuItems([$action])->getUserMenuItemGroups())['logout'])->toBe($action);
});

it("takes a link to its firewall's logout path that signs out, or that only looks like it, as the sign-out", function (Closure $url): void {
    $panel = ($this->deskPanel)('exit-desk');
    $action = Action::make('logout')->url($url($panel));

    expect($panel->userMenuItems([$action])->getUserMenuItemGroups()[0]['logout'] ?? null)->toBe($action);
})->with([
    "the panel's logout URL, whose query holds the token" => [static fn(Panel $panel): ?string => $panel->getLogoutUrl()],
    'the path on another host' => [static fn(): string => 'https://id.example.com/exit-desk/sign-out'],
    'the path on another port of the host' => [static fn(): string => 'http://localhost:8080/exit-desk/sign-out'],
    'a path under it' => [static fn(): string => '/exit-desk/sign-out/everywhere'],
]);

it("takes an action of the application's own named logout as its sign-out on a panel with a logout route, when it links elsewhere or runs", function (Closure $make): void {
    $action = $make();

    expect(($this->deskPanel)('signin-desk')->userMenuItems([$action])->getUserMenuItemGroups()[1]['logout'] ?? null)->toBe($action);
})->with([
    "a link to the logout route's path on another host" => [static fn(): Action => Action::make('logout')->url('https://id.example.com/signin-desk/logout')],
    'an action it runs' => [static fn(): Action => Action::make('logout')->action(static fn(): null => null)],
]);

it('takes an action named logout that a closure under another key returns as the sign-out in place of the default', function (): void {
    $action = Action::make('logout')->url('/sso/logout');

    $groups = ($this->deskPanel)('signin-desk')->userMenuItems(['signout' => static fn(): Action => $action])->getUserMenuItemGroups();

    expect(array_map(array_keys(...), $groups))->toBe([['profile', 'billing'], ['help', 'ping', 'logout']])
        ->and($groups[1]['logout'])->toBe($action);
});

<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Panels\SignInDesk\NamedUser;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Twig\Markup;

beforeEach(function (): void {
    $this->signedIn = function (string $uri, string $firewall, ?object $user = null): Crawler {
        $client = $this::getContainer()->get('test.client');
        assert($client instanceof KernelBrowser);

        $this->client = $client;

        if ($user === null) {
            $client->request('GET', '/signin-desk');
            $form = $client->followRedirect()->filter(Selectors::LOGIN_FORM)->form(['_username' => 'ada', '_password' => 'secret']);
            $client->submit($form);
        } else {
            $client->loginUser($user, $firewall);
        }

        return $client->request('GET', $uri);
    };

    $this->inPlainDeskRequest = function (): void {
        $request = new Request(attributes: ['_sylament_panel' => 'plain-desk'], server: ['REQUEST_URI' => '/plain-desk']);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this::getContainer()->get('request_stack')->push($request);
        $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken(new User('ada'), 'main'));
    };
});

it('opens a dropdown at the bottom end from a user icon button, holding the theme switcher', function (): void {
    $menu = $this->renderTwigComponent('SylamentPanels:UserMenu')->crawler()->filter(SupportSelectors::DROPDOWN . SupportSelectors::dropdownValue('placement', 'bottom-end'));

    expect($menu->filter(SupportSelectors::DROPDOWN_TRIGGER . ' ' . Selectors::USER_MENU_TRIGGER . ' svg')->text())->toBe('user-circle')
        ->and($menu->filter(SupportSelectors::DROPDOWN_PANEL . ' ' . SupportSelectors::THEME_SWITCHER)->count())->toBe(1);
});

it("renders an application's override of its trigger block in the dropdown's trigger", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    $trigger = $this->renderTwigComponent('SylamentPanels:UserMenu')->crawler()->filter(SupportSelectors::DROPDOWN_TRIGGER);

    expect($trigger)->toContainElement('.fixture-user-menu-trigger-override', 'Signed in')
        ->and($trigger->filter(Selectors::USER_MENU_TRIGGER))->toHaveCount(1);
});

it("renders Filament's user-menu positions around its dropdown, in the topbar and in the simple shell's strip", function (): void {
    $around = fn(string $uri): array => RenderHooksPanelProvider::markersAround($this->visit($uri)->filter('body'), Selectors::USER_MENU_TRIGGER, '[data-fixture-hook^="panels::user-menu"]');

    expect($around('/render-hooks/hooked-page'))->toBe(['panels::user-menu.before', Selectors::USER_MENU_TRIGGER, 'panels::user-menu.after'])
        ->and($around('/render-hooks/hooked-simple-page'))->toBe(['panels::user-menu.before', Selectors::USER_MENU_TRIGGER, 'panels::user-menu.after']);
});

it("forwards the caller's class and attributes to its dropdown beside its own, inside a signed-in user's live menu too", function (bool $signedIn): void {
    if ($signedIn) {
        ($this->inPlainDeskRequest)();
    }

    $menu = $this->renderTwigComponent('SylamentPanels:UserMenu', ['class' => 'caller-class', 'data-fixture' => 'kept'])->crawler();

    expect($menu->filter('.caller-class'))->toHaveCount(1)
        ->and($menu->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu.caller-class[data-fixture="kept"]'))->toHaveCount(1)
        ->and($menu->filter(Selectors::LIVE_USER_MENU . ' ' . SupportSelectors::DROPDOWN . '.caller-class'))->toHaveCount($signedIn ? 1 : 0);
})->with([
    'a guest' => [false],
    'a signed-in user' => [true],
]);

it("shows the signed-in user's name and avatar", function (): void {
    $user = new NamedUser('grace@example.com', 'Grace Hopper', 'https://cdn.example.com/grace.png');
    $menu = ($this->signedIn)('/plain-desk', 'main', $user)->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu');

    expect($menu->filter('.sy-dropdown-header-label')->text())->toBe('Grace Hopper')
        ->and($menu->filter(Selectors::USER_MENU_TRIGGER . ' img')->attr('src'))->toBe('https://cdn.example.com/grace.png')
        ->and($menu->filter(Selectors::USER_MENU_TRIGGER . ' img')->attr('alt'))->toBe('Avatar of Grace Hopper');
});

it('reads a user name that is markup as plain text', function (): void {
    $user = new NamedUser('grace@example.com', new Markup('Grace &amp; <b>Hopper</b>', 'UTF-8'));
    $menu = ($this->signedIn)('/plain-desk', 'main', $user)->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu');

    expect($menu->filter('.sy-dropdown-header-label')->text())->toBe('Grace & Hopper');
});

it('falls back to the identifier and the default avatar', function (): void {
    $menu = ($this->signedIn)('/signin-desk', 'signin_desk')->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu');
    $src = $menu->filter(Selectors::USER_MENU_TRIGGER . ' img')->attr('src');

    expect($menu->filter('.sy-dropdown-header-label')->text())->toBe('ada')
        ->and($src)->toContain('ui-avatars.com')
        ->and($src)->toContain('name=A');
});

it('signs out through a post form carrying the firewall token', function (): void {
    $page = ($this->signedIn)('/signin-desk', 'signin_desk');
    $form = $page->filter('form.sy-pa-user-menu-logout');

    expect($form)->toHaveCount(1)
        ->and($form->attr('action'))->toBe('/signin-desk/logout')
        ->and($form->attr('method'))->toBe('post')
        ->and($form->filter('input[name="_csrf_token"][type="hidden"]')->attr('value'))->not->toBeEmpty()
        ->and($form->filter('input[name="_csrf_token"]')->attr('data-controller'))->toBe('csrf-protection')
        ->and($form->filter('button[type="submit"] .sy-dropdown-item-label')->text())->toBe('Sign out');

    $client = $this->client;
    $client->submit($form->form());

    expect($client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();

    $client->request('GET', '/signin-desk');

    expect($client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();
});

it("keeps the user's avatar, name and sign-out when the live topbar and sidebar refresh under the page's path, the menu still under its panel's home", function (): void {
    ($this->signedIn)('/signin-desk', 'signin_desk');
    $client = $this->client;

    foreach ([['/signin-desk', Selectors::LIVE_TOPBAR, '/signin-desk'], ['/signin-desk/secure', Selectors::LIVE_TOPBAR, '/signin-desk'], ['/signin-desk-rail', Selectors::LIVE_SIDEBAR, '/signin-desk-rail']] as [$page, $root, $home]) {
        $shell = $client->request('GET', $page)->filter($root);
        $url = (string) $shell->attr('data-live-url-value');

        $client->request('POST', $url . '/refresh', ['data' => json_encode(['props' => $this::liveProps($shell)], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        $render = new Crawler((string) $client->getResponse()->getContent(), 'http://localhost' . $page);
        $live = $render->filter(Selectors::LIVE_USER_MENU);
        $menu = $render->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu');
        $form = $menu->filter('form.sy-pa-user-menu-logout');

        expect($url)->toStartWith($page . '/_live/')
            ->and($client->getResponse()->getStatusCode())->toBe(200)
            ->and($live->attr('data-live-url-value'))->toBe($home . '/_live/SylamentPanels:SimpleUserMenu')
            ->and($this::liveProps($live)['@attributes']['data-sy-page'] ?? null)->toBe($home)
            ->and($menu->filter('.sy-pa-user-menu-trigger img')->attr('src'))->toContain('ui-avatars.com')
            ->and($menu->filter('.sy-dropdown-header-label')->text())->toBe('ada')
            ->and($form->attr('action'))->toBe('/signin-desk/logout')
            ->and($form->filter('input[name="_csrf_token"]')->attr('value'))->not->toBeEmpty();
    }
});

it('refuses a sign-out post without the token', function (): void {
    ($this->signedIn)('/signin-desk', 'signin_desk');
    $client = $this->client;

    $client->request('POST', '/signin-desk/logout');
    $client->request('GET', '/signin-desk');

    expect($client->getResponse()->getStatusCode())->toBe(200);
});

it('draws no sign-out item when the firewall has no logout', function (): void {
    $page = ($this->signedIn)('/plain-desk', 'main', new User('ada'));

    expect($page->filter('.sy-pa-user-menu .sy-dropdown-header-label')->text())->toBe('ada')
        ->and($page->filter('form.sy-pa-user-menu-logout'))->toHaveCount(0)
        ->and($page->filter('.sy-pa-user-menu')->text())->not->toContain('Sign out');
});

it("draws an application's own logout action as that action draws, in place of the firewall's form", function (Closure $items): void {
    $this::getContainer()->get(PanelRegistry::class)->get('signin-desk')?->userMenuItems($items());

    $menu = ($this->signedIn)('/signin-desk', 'signin_desk', new InMemoryUser('ada', 'secret', ['ROLE_ADMIN']))->filter(Selectors::LIVE_USER_MENU . ' .sy-pa-user-menu');

    expect($menu)->toContainElement('a.sy-dropdown-item[href="/sso/logout"] .sy-dropdown-item-label', 'Leave')
        ->and($menu->filter('form'))->toHaveCount(0);
})->with([
    'an action registered under its name' => [static fn(): array => [Action::make('logout')->label('Leave')->url('/sso/logout')]],
    'a closure under the logout key returning another action' => [static fn(): array => ['logout' => static fn(Action $action): Action => Action::make('logout')->label('Leave')->url('/sso/logout')]],
]);

it("draws a signed-in user's menu as a live root of its own under its panel's home path wherever it is drawn, the static topbar included", function (): void {
    ($this->inPlainDeskRequest)();

    $end = $this->renderTwigComponent('SylamentPanels:Topbar')->crawler()->filter('.sy-pa-topbar-end');
    $menu = $end->filter(Selectors::LIVE_USER_MENU);

    expect($menu)->toHaveCount(1)
        ->and($menu->attr('data-live-url-value'))->toBe('/plain-desk/_live/SylamentPanels:SimpleUserMenu')
        ->and($this::liveProps($menu)['@attributes']['data-sy-page'] ?? null)->toBe('/plain-desk')
        ->and($menu->filter('.sy-pa-user-menu .sy-dropdown-header-label')->text())->toBe('ada')
        ->and($menu->filter('.sy-pa-user-menu .sy-dropdown-item[data-live-name-param="ping"]')->text())->toBe('Ping');
});

it("draws a signed-in user's ordinary menu when told not to be live, keeping the items that link and leaving out those that run an action", function (): void {
    ($this->inPlainDeskRequest)();

    $render = $this->renderTwigComponent('SylamentPanels:UserMenu', ['live' => false])->crawler();
    $menu = $render->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu');

    expect($render->filter('[data-controller~="live"]'))->toHaveCount(0)
        ->and($menu->filter('.sy-dropdown-header-label')->text())->toBe('ada')
        ->and($menu->filter(Selectors::USER_MENU_TRIGGER . ' img'))->toHaveCount(1)
        ->and($menu)->toContainElement('a.sy-dropdown-item[href="/plain-desk/docs"] .sy-dropdown-item-label', 'Docs')
        ->and($menu->text())->not->toContain('Ping')
        ->and($menu->filter('[data-live-action-param]'))->toHaveCount(0);
});

it('draws no account half for a guest', function (): void {
    $client = $this::getContainer()->get('test.client');
    assert($client instanceof KernelBrowser);
    $page = $client->request('GET', '/plain-desk');
    $menu = $page->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu');

    expect($menu->filter(SupportSelectors::THEME_SWITCHER))->toHaveCount(1)
        ->and($menu->filter('img'))->toHaveCount(0)
        ->and($menu->filter('.sy-dropdown-header'))->toHaveCount(0)
        ->and($menu->filter('form'))->toHaveCount(0);
});

it('draws no menu at all when the panel turns its user menu off', function (): void {
    expect($this->visit('/user-menu-off'))->not->toContainElement('.sy-pa-user-menu')
        ->and($this->visit('/user-menu-off'))->toContainElement('.sy-pa-topbar');
});

it('moves the menu to the sidebar footer when the panel puts it there, naming the user on the trigger', function (): void {
    $user = new NamedUser('grace@example.com', 'Grace Hopper', 'https://cdn.example.com/grace.png');
    $page = ($this->signedIn)('/user-menu-sidebar', 'main', $user);

    expect($page->filter('.sy-pa-topbar .sy-pa-user-menu'))->toHaveCount(0)
        ->and($page->filter('.sy-pa-sidebar-footer .sy-pa-user-menu button[aria-label="Grace Hopper"]'))->toHaveCount(1)
        ->and($page->filter('.sy-pa-sidebar-footer .sy-pa-user-menu-trigger-text')->text())->toBe('Grace Hopper');
});

it('orders the menu items with profile first and logout last', function (): void {
    $items = ($this->signedIn)('/signin-desk', 'signin_desk')->filter('.sy-pa-user-menu .sy-dropdown-panel')->filter('.sy-dropdown-header-label, .sy-dropdown-item-label')->each(static fn(Crawler $node): string => mb_trim($node->text()));

    expect($items)->toContain('Billing')
        ->and($items[0])->toBe('ada')
        ->and(array_last($items))->toBe('Sign out');
});

it('draws each group of items as a list of its own after the theme switcher, the logout item closing the last', function (): void {
    $lists = ($this->signedIn)('/signin-desk', 'signin_desk')->filter('.sy-pa-user-menu .sy-dropdown-panel .sy-dropdown-list')->each(static fn(Crawler $list): array => $list->filter('.sy-dropdown-item-label')->each(static fn(Crawler $label): string => mb_trim($label->text())));

    expect(array_slice($lists, -2))->toBe([['Billing'], ['Help', 'Sign out']]);
});

it('draws the profile item in the list, linking where it points, once it has a URL', function (): void {
    $user = new NamedUser('grace@example.com', 'Grace Hopper', 'https://cdn.example.com/grace.png');
    $menu = ($this->signedIn)('/user-menu-sidebar', 'main', $user)->filter('.sy-pa-sidebar-footer .sy-pa-user-menu');

    expect($menu->filter('.sy-dropdown-header'))->toHaveCount(0)
        ->and($menu)->toContainElement('a.sy-dropdown-item[href="/user-menu-sidebar/me"] .sy-dropdown-item-label', 'Grace Hopper');
});

it('draws the profile item as an entry mounting its action, and no header, once the profile key gives it one', function (): void {
    $this::getContainer()->get(PanelRegistry::class)->get('plain-desk')?->userMenuItems(['profile' => fn(Action $action): Action => $action->action(fn(): null => null)]);

    $menu = ($this->signedIn)('/plain-desk', 'main', new User('ada'))->filter(Selectors::LIVE_USER_MENU . ' .sy-pa-user-menu');

    expect($menu->filter('.sy-dropdown-header'))->toHaveCount(0)
        ->and($menu)->toContainElement('.sy-dropdown-item[data-live-name-param="profile"] .sy-dropdown-item-label', 'ada');
});

it("draws an item that runs an action as an entry mounting it on the menu's own live root, and no hidden item", function (): void {
    $menu = ($this->signedIn)('/plain-desk', 'main', new User('ada'))->filter(Selectors::LIVE_USER_MENU);
    $ping = $menu->filter('.sy-pa-user-menu .sy-dropdown-item[data-live-name-param="ping"]');

    expect($ping->text())->toBe('Ping')
        ->and($ping->attr('data-live-action-param'))->toBe('mountAction')
        ->and(explode(' ', (string) $ping->attr('data-action')))->toContain('live#action')
        ->and($menu->filter('.sy-pa-user-menu')->text())->not->toContain('Secret');
});

it('renders the profile hooks around the header', function (): void {
    $page = ($this->signedIn)('/signin-desk', 'signin_desk');
    $order = RenderHooksPanelProvider::markersAround($page->filter('.sy-pa-user-menu'), '.sy-dropdown-header', '[data-fixture-hook^="panels::user-menu.profile"]');

    expect($order)->toBe([PanelsRenderHook::USER_MENU_PROFILE_BEFORE, '.sy-dropdown-header', PanelsRenderHook::USER_MENU_PROFILE_AFTER]);
});

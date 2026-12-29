<?php

declare(strict_types=1);

use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\Auth\Http\Responses\Contracts\EmailVerificationResponse;
use Sylament\Panels\Auth\Pages\EmailVerification\EmailVerificationPrompt;
use Sylament\Panels\EventListener\LivePagePathListener;
use Sylament\Panels\EventListener\RequireVerifiedEmailListener;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Verified\NotePage;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\Router;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Component\Security\Http\Logout\LogoutUrlGenerator;

/*
 * Every request goes through a client, as a browser's would, and a live request replays the props a page load handed
 * out: ada's address is not verified, grace's is.
 */

beforeEach(function (): void {
    $this->prompt = 'http://localhost/verified-desk/email-verification/prompt';
    $this->desk = $this::getContainer()->get(PanelRegistry::class)->get('verified-desk');
    $this->ada = new Account('ada@example.com', 'hash', 'Ada');
    $this->grace = new Account('grace@example.com', 'hash', 'Grace');
    $this->grace->isVerified = true;
    $this->seed($this->ada, $this->grace, new Garden('Kitchen'));

    $this->signIn = function (Account $account, string $firewall = 'account_desk'): KernelBrowser {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($account, $firewall);

        return $client;
    };

    // The live root the selector finds on the page, by default the page's own: where it posts, and the props it posts.
    $this->open = function (KernelBrowser $client, string $page, string $selector = Selectors::PAGE . ', ' . Selectors::SIMPLE_PAGE): array {
        $root = $this->visit($page, $client)->filter($selector)->first();

        return [(string) $root->attr('data-live-url-value'), $this::liveProps($root)];
    };

    // Posts the props as UX's `fetch` does, and answers the status and where the browser is sent.
    $this->post = static function (KernelBrowser $client, string $url, array $props, array $data = []): array {
        $client->request('POST', $url, ['data' => json_encode(['props' => $props, ...$data], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
        $headers = $client->getResponse()->headers;

        return [$client->getResponse()->getStatusCode(), $headers->has('X-Live-Redirect') ? $headers->get('Location') : null];
    };

    // Opens the URL, and answers the status and where the browser is sent.
    $this->get = static function (KernelBrowser $client, string $url): array {
        $client->request('GET', $url);

        return [$client->getResponse()->getStatusCode(), $client->getResponse()->headers->get('Location')];
    };
    $this->search = ['updated' => ['search' => 'Kitchen']];
});

it('sends an unverified user to the prompt from a page and from a live request', function (): void {
    [$url, $props] = ($this->open)(($this->signIn)($this->grace), '/verified-desk/members');
    $client = ($this->signIn)($this->ada);

    expect(($this->get)($client, '/verified-desk/members'))->toBe([302, $this->prompt])
        ->and(($this->get)($client, '/verified-desk/members-gardens'))->toBe([302, $this->prompt])
        ->and(($this->get)($client, '/verified-desk/profile'))->toBe([302, $this->prompt])
        ->and(($this->post)($client, $url . '/ping', $props))->toBe([204, $this->prompt])
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
});

it('lets a verified user through', function (): void {
    $client = ($this->signIn)($this->grace);
    [$url, $props] = ($this->open)($client, '/verified-desk/members');

    expect(($this->post)($client, $url . '/ping', $props))->toBe([200, null])
        ->and($client->getResponse()->getContent())->toContain('pinged by grace@example.com')
        ->and(($this->get)($client, '/verified-desk/members-gardens'))->toBe([200, null]);
});

it('opens a page or a resource that asks for no verification', function (): void {
    $client = ($this->signIn)($this->ada);
    [$url, $props] = ($this->open)($client, '/verified-desk');

    expect(($this->post)($client, $url . '/ping', $props))->toBe([200, null])
        ->and($client->getResponse()->getContent())->toContain('pinged by ada@example.com')
        ->and(($this->get)($client, '/verified-desk/public-gardens'))->toBe([200, null]);
});

it("refuses an unverified user's global search though the home page asks for none", function (): void {
    $client = ($this->signIn)($this->ada);
    [$searchUrl, $searchProps] = ($this->open)($client, '/verified-desk', Selectors::GLOBAL_SEARCH);
    [$menuUrl, $menuProps] = ($this->open)($client, '/verified-desk', Selectors::LIVE_USER_MENU);
    $grace = ($this->signIn)($this->grace);
    [$graceUrl, $graceProps] = ($this->open)($grace, '/verified-desk', Selectors::GLOBAL_SEARCH);

    expect($searchUrl)->toStartWith('/verified-desk/_live/')
        ->and(($this->post)($client, $searchUrl, $searchProps, $this->search))->toBe([204, $this->prompt])
        ->and(($this->post)($client, $menuUrl, $menuProps))->toBe([204, $this->prompt])
        ->and(($this->post)($grace, $graceUrl, $graceProps, $this->search))->toBe([200, null])
        ->and($grace->getCrawler())->toContainElement(Selectors::GLOBAL_SEARCH_RESULT_HEADING, 'Kitchen');
});

it("refuses an unverified user's global search under a home that only redirects", function (): void {
    [$url, $props] = ($this->open)(($this->signIn)($this->grace), '/unruled-desk/members', Selectors::GLOBAL_SEARCH);

    expect($url)->toStartWith('/unruled-desk/_live/')
        ->and(($this->post)(($this->signIn)($this->ada), $url, $props, $this->search))
        ->toBe([204, 'http://localhost/unruled-desk/email-verification/prompt']);
});

it("refuses an unverified user a search of the application's own class", function (): void {
    $client = ($this->signIn)($this->ada);
    [$url, $props] = ($this->open)($client, '/verified-desk/directory', '[data-live-name-value="Panels:MembersSearch"]');

    expect($url)->toStartWith('/verified-desk/_live/')
        ->and(($this->post)($client, $url, $props, $this->search))->toBe([204, $this->prompt]);
});

it("refuses a page's replayed request once its user is unverified again", function (): void {
    $client = ($this->signIn)($this->grace);
    [$url, $props] = ($this->open)($client, '/verified-desk/members');
    $grace = $this->reload($this->grace);
    $grace->markEmailAsUnverified();
    $this->entityManager()->flush();

    expect(($this->post)($client, $url . '/ping', $props))->toBe([204, $this->prompt])
        ->and(($this->post)($client, $url . '/_batch', $props, ['actions' => [['name' => 'ping', 'args' => []]]]))->toBe([204, $this->prompt])
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
});

it('sends a guest to sign in on a panel with no access rule', function (): void {
    [$url, $props] = ($this->open)(($this->signIn)($this->grace), '/unruled-desk/members');
    $guest = $this::getContainer()->get('test.client');

    expect(($this->get)($guest, '/unruled-desk/members'))->toBe([302, 'http://localhost/account-desk/login'])
        ->and(($this->post)($guest, $url . '/ping', $props))->toBe([204, 'http://localhost/account-desk/login'])
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
});

it('throws for a user class that cannot say whether it is verified, naming the contract', function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->loginUser(new User('ada@example.com'), 'main');

    expect(fn(): Crawler => $this->visit('/uncontracted-desk/members', $client))
        ->toThrow(static function (LogicException $exception): void {
            expect($exception->getMessage())->toContain('"uncontracted-desk"')->toContain(User::class)->toContain(MustVerifyEmail::class);
        });
});

it("leaves the guest pages, the prompt, the links, the logout and the panel's own routes alone", function (): void {
    $guestPages = array_map(function (string $url): array {
        $guest = $this::getContainer()->get('test.client');
        [$live, $props] = ($this->open)($guest, $url);

        return ($this->post)($guest, $live, $props);
    }, [
        '/verified-desk/login',
        '/verified-desk/register',
        '/verified-desk/password-reset/request',
        $this->desk->getResetPasswordUrl($this->ada),
    ]);
    $client = ($this->signIn)($this->ada);
    [$prompt, $promptProps] = ($this->open)($client, $this->prompt);

    expect($guestPages)->toBe(array_fill(0, 4, [200, null]))
        ->and(($this->post)($client, $prompt, $promptProps))->toBe([200, null])
        ->and(($this->get)($client, $this->desk->getVerifyEmailChangeUrl($this->ada, 'new@example.com')))->toBe([302, 'http://localhost/verified-desk/profile'])
        ->and(($this->get)($client, $this->desk->getBlockEmailChangeVerificationUrl($this->ada, 'new@example.com', hash('sha256', 'change'))))->toBe([302, 'http://localhost/verified-desk/profile'])
        ->and(($this->get)($client, '/verified-desk/reports/2026'))->toBe([200, null]);

    $client->submit($this->visit($this->prompt, $client)->filter(Selectors::USER_MENU_LOGOUT_FORM)->form());

    expect($client->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue()
        ->and(($this->get)($client, $this->prompt))->toBe([302, 'http://localhost/account-desk/login'])
        ->and(($this->get)(($this->signIn)($this->ada), $this->desk->getVerifyEmailUrl($this->ada)))->toBe([302, 'http://localhost/verified-desk']);
});

it('returns a verified user to the page the gate turned them away from', function (): void {
    $client = ($this->signIn)($this->ada);
    [$url, $props] = ($this->open)($client, '/verified-desk', Selectors::GLOBAL_SEARCH);

    expect(($this->get)($client, '/verified-desk/members?tab=2'))->toBe([302, $this->prompt])
        ->and(($this->post)($client, $url, $props, $this->search))->toBe([204, $this->prompt])
        ->and(($this->get)($client, $this->desk->getVerifyEmailUrl($this->ada)))->toBe([302, 'http://localhost/verified-desk/members?tab=2']);
});

it("sends a verified user on from the prompt page, and leaves a prompt of the application's own to its controller", function (): void {
    $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($this->reload($this->grace), 'account_desk', ['ROLE_USER']));
    $ask = function (array $attributes): ?string {
        $request = Request::create($this->prompt);
        $request->attributes->add(['_route' => 'sylament.verified-desk.auth.email-verification.prompt', '_sylament_panel' => 'verified-desk', ...$attributes]);
        $this::getContainer()->get('request_stack')->push($request);
        $event = new RequestEvent($this::$kernel, $request, HttpKernelInterface::MAIN_REQUEST);
        $this::getContainer()->get('sylament_panels.require_verified_email_listener')->onKernelRequest($event);

        return $event->getResponse()?->headers->get('Location');
    };

    expect($ask(['_sylament_page' => EmailVerificationPrompt::class]))->toBe('http://localhost/verified-desk')
        ->and($ask([]))->toBeNull();
});

it("holds under an import prefix and on a panel's domain", function (string $environment, string $host, string $firewall, string $path): void {
    $this::bootKernel(['environment' => $environment]);
    [$grace, $ada] = array_map(function (Account $account) use ($host, $firewall): KernelBrowser {
        $client = ($this->signIn)($account, $firewall);
        $client->setServerParameter('HTTP_HOST', $host);

        return $client;
    }, [$this->grace, $this->ada]);
    [$url, $props] = ($this->open)($grace, $path . '/members');
    $prompt = "http://{$host}{$path}/email-verification/prompt";

    expect(($this->get)($ada, $path . '/members'))->toBe([302, $prompt])
        ->and(($this->post)($ada, $url . '/ping', $props))->toBe([204, $prompt])
        ->and(($this->get)($ada, $prompt))->toBe([200, null])
        ->and(($this->post)($grace, $url . '/ping', $props))->toBe([200, null]);
})->with('verified desk mounts');

it('refuses an unverified user the live requests of a panel another one answers for on the host', function (): void {
    $grace = ($this->signIn)($this->grace);
    [$url, $props] = ($this->open)($grace, '/verified-desk/members');
    [$tallyUrl, $tallyProps] = ($this->open)($grace, '/verified-desk/tally-page', Selectors::TALLY_COUNTER);
    $client = ($this->signIn)($this->ada);
    [$searchUrl, $searchProps] = ($this->open)($client, '/verified-desk', Selectors::GLOBAL_SEARCH);
    $client->setServerParameter('HTTP_HOST', 'twin-desk.example.test');
    [$twinUrl, $twinProps] = ($this->open)($client, '/verified-desk/members');
    [$servedUrl, $servedProps] = ($this->open)($client, '/verified-desk/public-gardens', Selectors::GLOBAL_SEARCH);
    $prompt = 'http://twin-desk.example.test/verified-desk/email-verification/prompt';

    expect(($this->post)($client, $twinUrl . '/ping', $twinProps))->toBe([200, null])
        ->and(($this->post)($client, $searchUrl, $searchProps, $this->search))->toBe([404, null])
        ->and(($this->post)($client, $servedUrl, $servedProps, $this->search))->toBe([404, null])
        ->and(($this->post)($client, $tallyUrl . '/increment', $tallyProps))->toBe([404, null])
        ->and(($this->post)($client, $url . '/ping', $props))->toBe([404, null])
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
        ->and(($this->get)($client, $prompt))->toBe([200, null]);
});

it('holds an unverified user at a page that alone asks, on its own host and on one that serves no such page', function (): void {
    [$grace, $ada] = array_map(function (Account $account): KernelBrowser {
        $client = ($this->signIn)($account);
        $client->setServerParameter('HTTP_HOST', 'optional-desk.example.test');

        return $client;
    }, [$this->grace, $this->ada]);
    [$url, $props] = ($this->open)($grace, '/verified-desk-optional/asking');
    $prompt = 'http://optional-desk.example.test/verified-desk-optional/email-verification/prompt';

    expect(($this->get)($ada, '/verified-desk-optional/asking'))->toBe([302, $prompt])
        ->and(($this->post)($ada, $url . '/ping', $props))->toBe([204, $prompt]);

    $ada->setServerParameter('HTTP_HOST', 'localhost');

    expect(($this->post)($ada, $url . '/ping', $props))->toBe([204, $prompt])
        ->and(($this->post)($ada, $url . '/ping', array_diff_key($props, ['panelId' => true])))->toBe([204, $prompt]);
});

it("asks a user menu's own panel where no panel answers its home path on the host", function (): void {
    $client = ($this->signIn)($this->ada);
    $client->setServerParameter('HTTP_HOST', 'optional-desk.example.test');
    [$url, $props] = ($this->open)($client, '/verified-desk-optional/notes/50', Selectors::LIVE_USER_MENU);
    $own = ($this->post)($client, $url, $props);
    $client->setServerParameter('HTTP_HOST', 'localhost');

    expect($own)->toBe([200, null])
        ->and(($this->post)($client, $url, $props))->toBe([404, null]);
});

it('refuses an unverified user a page that alone asks on the host of another panel that serves its path', function (): void {
    [$url, $props] = ($this->open)(($this->signIn)($this->grace), '/verified-desk-asking/asking');
    $client = ($this->signIn)($this->ada);
    $client->setServerParameter('HTTP_HOST', 'twin-desk.example.test');
    [$twinUrl, $twinProps] = ($this->open)($client, '/verified-desk-asking/asking');

    expect(($this->post)($client, $twinUrl . '/ping', $twinProps))->toBe([200, null])
        ->and(($this->post)($client, $url . '/ping', $props))->toBe([404, null]);
});

it('asks the page of a path that holds an encoded percent sign', function (): void {
    $client = ($this->signIn)($this->ada);
    $client->setServerParameter('HTTP_HOST', 'optional-desk.example.test');
    $page = '/verified-desk-optional/notes/50%252F50';
    [, $props] = ($this->open)($client, $page);

    expect(($this->post)($client, $page . '/_live/' . NotePage::getComponentName() . '/ping', $props))->toBe([200, null]);
});

it('asks nothing on a panel without emailVerification()', function (): void {
    $currentUser = new CurrentUser(new RequestStack(), new ServiceLocator([]));
    $currentUser->setSecurity(
        new Security(new ServiceLocator(['security.token_storage' => static fn(): never => throw new LogicException('It read the user.')])),
        new LogoutUrlGenerator(),
        new AuthenticationUtils(new RequestStack()),
        new HttpUtils(),
    );
    $listener = new RequireVerifiedEmailListener(
        $this::getContainer()->get(PanelRegistry::class),
        $currentUser,
        new Router(new ClosureLoader(), static fn(): never => throw new LogicException('It matched a route.')),
        $this::getContainer()->get(EmailVerificationResponse::class),
        static fn(): never => throw new LogicException('It read a component.'),
    );
    $ask = function (string $page, bool $isLive) use ($listener): bool {
        [$url] = ($this->open)(($this->signIn)($this->grace), $page);
        $request = $isLive ? Request::create($url, 'POST') : Request::create($page);
        $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
        $request->attributes->set(LivePagePathListener::PAGE_PATH_ATTRIBUTE, $page);
        $event = new RequestEvent($this::$kernel, $request, HttpKernelInterface::MAIN_REQUEST);
        $listener->onKernelRequest($event);

        return $event->hasResponse();
    };

    expect($ask('/gated-desk/open-page', false))->toBeFalse()
        ->and($ask('/gated-desk/open-page', true))->toBeFalse()
        ->and(fn(): bool => $ask('/verified-desk/members', false))->toThrow(LogicException::class, 'It read the user.')
        ->and(fn(): bool => $ask('/verified-desk/members', true))->toThrow(LogicException::class, 'It matched a route.');
});

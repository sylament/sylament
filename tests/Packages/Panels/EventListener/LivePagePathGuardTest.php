<?php

declare(strict_types=1);

use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Seedling;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\GatedDesk\LedgerPage;
use Sylament\Tests\Fixtures\Panels\GatedDesk\OpenPage;
use Sylament\Tests\Fixtures\Panels\GatedDesk\VaultPage;
use Sylament\Tests\Fixtures\Panels\GatedTwin\GatedTwinPanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\TaggedPlantsRelationManager;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Sylament\Tests\Fixtures\Tables\TablePageController;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Twig\Error\RuntimeError;

/*
 * Every request goes through a client, as a browser's would, and every live request replays the props a page load
 * handed out, so each answer is the one the firewall, the guard and UX give a captured page.
 */

/**
 * The live URL and props the page's root carries for the client, signed in as the user when one is given.
 *
 * @return array{url: string, props: array<string, mixed>}
 */
$load = function (KernelBrowser $client, string $page, ?User $user = null): array {
    if ($user instanceof User) {
        $client->loginUser($user);
    }

    $markup = $this->visit($page, $client);

    return [
        'url' => (string) $markup->filter(Selectors::PAGE . TablesSelectors::LIVE_PROPS)->attr('data-live-url-value'),
        'props' => $this::renderedLiveProps($markup),
    ];
};

/**
 * The live URL and props of the live root the selector finds in the markup.
 *
 * @return array{url: string, props: array<string, mixed>}
 */
$read = function (Crawler $markup, string $selector): array {
    $root = $markup->filter($selector);

    return ['url' => (string) $root->attr('data-live-url-value'), 'props' => $this::liveProps($root)];
};

/**
 * Posts the props to the URL as UX's `fetch` does, and answers the status.
 *
 * @param array<string, mixed> $props
 */
$post = static function (KernelBrowser $client, string $url, array $props): int {
    $client->request('POST', $url, ['data' => json_encode(['props' => $props], JSON_THROW_ON_ERROR)], server: [
        'HTTP_ACCEPT' => 'application/vnd.live-component+html',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);

    return $client->getResponse()->getStatusCode();
};

$admin = static fn(): User => new User('ada@example.com', ['ROLE_ADMIN']);

it('refuses an anonymous live request at the firewall under the page path', function () use ($load, $post, $admin): void {
    $ledger = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/ledger-page', $admin());

    expect($post($this::getContainer()->get('test.client'), $ledger['url'] . '/ping', $ledger['props']))->toBe(401);
});

it('runs the action for the admitted user', function () use ($load, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/gated-desk/ledger-page', $admin());

    expect($ledger['url'])->toBe('/gated-desk/ledger-page/_live/' . LedgerPage::getComponentName())
        ->and($post($client, $ledger['url'] . '/ping', $ledger['props']))->toBe(200)
        ->and($client->getResponse()->getContent())->toContain('pinged by ada@example.com');
});

it('refuses the props on UX’s own route', function () use ($load, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/gated-desk/ledger-page', $admin());

    expect($post($client, '/_components/' . LedgerPage::getComponentName() . '/ping', $ledger['props']))->toBe(404)
        ->and($client->getResponse()->getContent())->not->toContain('pinged by');
});

it('refuses the props under another page’s path', function () use ($load, $post, $admin): void {
    $ledger = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/ledger-page', $admin());
    $guest = $this::getContainer()->get('test.client');
    $open = $load->call($this, $guest, '/gated-desk/open-page');

    expect($post($guest, '/gated-desk/open-page/_live/' . LedgerPage::getComponentName() . '/ping', $ledger['props']))->toBe(404)
        ->and($guest->getResponse()->getContent())->not->toContain('pinged by')
        ->and($post($guest, '/gated-desk/open-page/_live/' . OpenPage::getComponentName() . '/ping', $open['props']))->toBe(200);
});

it('answers a guest’s replay under a gated page with the firewall’s refusal before the guard’s', function () use ($load, $post, $admin): void {
    $ledger = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/ledger-page', $admin());

    expect($post($this::getContainer()->get('test.client'), '/gated-desk/vault-page/_live/' . LedgerPage::getComponentName() . '/ping', $ledger['props']))->toBe(401);
});

it('refuses a batch under another page’s path before UX hydrates it', function () use ($load, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/gated-desk/ledger-page', $admin());
    $batch = static function (KernelBrowser $client, string $path) use ($ledger): int {
        $client->request('POST', $path . '/_live/' . LedgerPage::getComponentName() . '/_batch', ['data' => json_encode(['props' => $ledger['props'], 'actions' => [['name' => 'ping', 'args' => []]]], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        return $client->getResponse()->getStatusCode();
    };

    expect($batch($this::getContainer()->get('test.client'), '/gated-desk/open-page'))->toBe(404)
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
        ->and($batch($client, '/gated-desk/ledger-page'))->toBe(200)
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toContain('hydrated');
});

it('holds a page rule for its live requests', function () use ($load, $post, $admin): void {
    $vault = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/vault-page', new User('root@example.com', ['ROLE_SUPER']));
    $client = $this::getContainer()->get('test.client');
    $client->loginUser($admin());

    expect($vault['url'])->toBe('/gated-desk/vault-page/_live/' . VaultPage::getComponentName())
        ->and($post($client, $vault['url'] . '/ping', $vault['props']))->toBe(403);
});

it('runs a guest page’s live request under its own public rule', function () use ($load, $post): void {
    $client = $this::getContainer()->get('test.client');
    $open = $load->call($this, $client, '/gated-desk/open-page');

    expect($post($client, $open['url'] . '/ping', $open['props']))->toBe(200)
        ->and($client->getResponse()->getContent())->toContain('pinged by nobody')
        ->and($open['url'])->toBe('/gated-desk/open-page/_live/' . OpenPage::getComponentName());
});

it('refuses a live request without a stamp', function () use ($load, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/gated-desk/ledger-page', $admin());
    $props = $ledger['props'];

    expect($props['@attributes'] ?? null)->toHaveKey('data-sy-page');

    unset($props['@attributes']['data-sy-page']);

    expect($post($client, $ledger['url'] . '/ping', $props))->toBe(404)
        ->and($client->getResponse()->getContent())->not->toContain('pinged by');
});

it('refuses a live request whose path differs from its stamped page path under an import prefix', function (string $environment, string $replayed) use ($load, $post): void {
    $this::bootKernel(['environment' => $environment]);
    $client = $this::getContainer()->get('test.client');
    $ledger = $load->call($this, $client, '/en/gated-desk/ledger-page');

    expect($ledger['url'])->toBe('/en/gated-desk/ledger-page/_live/' . LedgerPage::getComponentName())
        ->and($post($client, $replayed . '/_live/' . LedgerPage::getComponentName() . '/ping', $ledger['props']))->toBe(404)
        ->and($post($client, $ledger['url'] . '/ping', $ledger['props']))->toBe(200)
        ->and($client->getResponse()->getContent())->toContain('pinged by nobody');
})->with([
    'the prefix written twice' => ['prefixed_panel_routes', '/en/en/gated-desk/ledger-page'],
    'another locale’s prefix' => ['localized_panel_routes', '/fr/gated-desk/ledger-page'],
]);

it('refuses a panel’s page on the host of another panel that answers its path, and runs each panel’s own', function (string $environment, string $path) use ($load, $post, $admin): void {
    $this::bootKernel(['environment' => $environment]);
    $client = $this::getContainer()->get('test.client');
    $tally = $load->call($this, $client, $path . '/tally-page', $admin());
    $guest = $this::getContainer()->get('test.client');
    $guest->setServerParameter('HTTP_HOST', GatedTwinPanelProvider::DOMAIN);
    $twin = $load->call($this, $guest, $path . '/tally-page');

    expect($twin['url'])->toBe($tally['url'])
        ->and($post($guest, $tally['url'], $tally['props']))->toBe(404)
        ->and($post($guest, $twin['url'], $twin['props']))->toBe(200)
        ->and($post($client, $tally['url'], $tally['props']))->toBe(200);
})->with([
    'no prefix' => ['test', '/gated-desk'],
    'a prefix' => ['prefixed_panel_routes', '/en/gated-desk'],
    'a localized prefix' => ['localized_panel_routes', '/fr/gated-desk'],
]);

it('refuses an application’s opted-in component on the host of another panel that answers its page’s path', function () use ($read, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $client->loginUser($admin());
    $tally = $read->call($this, $this->visit('/gated-desk/tally-page', $client), Selectors::TALLY_COUNTER);
    $guest = $this::getContainer()->get('test.client');
    $guest->setServerParameter('HTTP_HOST', GatedTwinPanelProvider::DOMAIN);

    expect($tally['props']['@attributes']['data-sy-panel'] ?? null)->toBe('gated-desk')
        ->and($post($guest, $tally['url'] . '/increment', $tally['props']))->toBe(404);
});

it('runs no hook of an application’s opted-in component on a host its panel is not served on', function () use ($read, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $client->loginUser($admin());
    $client->setServerParameter('HTTP_HOST', GatedTwinPanelProvider::DOMAIN);
    $jotter = $read->call($this, $this->visit('/gated-desk/jotter-page', $client), '[data-live-name-value="Panels:Jotter"]');
    $type = function (string $host) use ($client, $jotter): array {
        $client->setServerParameter('HTTP_HOST', $host);
        $client->request('POST', $jotter['url'], ['data' => json_encode(['props' => $jotter['props'], 'updated' => ['note' => 'typed']], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        return [$client->getResponse()->getStatusCode(), $this::getContainer()->get(HookLog::class)->hooks];
    };

    expect($type(mb_strtoupper(GatedTwinPanelProvider::DOMAIN)))->toBe([200, ['noted: typed']])
        ->and($type('localhost'))->toBe([404, []]);
});

it('reads the stamp of a live GET from its query, ahead of UX refusing the method a page does not take', function () use ($load, $admin): void {
    $ledger = $load->call($this, $this::getContainer()->get('test.client'), '/gated-desk/ledger-page', $admin());
    $guest = $this::getContainer()->get('test.client');
    $open = $load->call($this, $guest, '/gated-desk/open-page');
    $get = static function (string $url, array $props) use ($guest): int {
        $guest->request('GET', $url . '?' . http_build_query(['props' => json_encode($props, JSON_THROW_ON_ERROR)]), server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        return $guest->getResponse()->getStatusCode();
    };

    expect($get('/gated-desk/open-page/_live/' . LedgerPage::getComponentName(), $ledger['props']))->toBe(404)
        ->and($get($open['url'], $open['props']))->toBe(405);
});

it('puts an application’s opted-in component under its page’s path', function () use ($read, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $client->loginUser($admin());
    $tally = $read->call($this, $this->visit('/gated-desk/tally-page', $client), Selectors::TALLY_COUNTER);

    expect($tally['url'])->toBe('/gated-desk/tally-page/_live/Panels:TallyCounter')
        ->and($tally['props']['@attributes']['data-sy-page'] ?? null)->toBe('/gated-desk/tally-page')
        ->and($post($this::getContainer()->get('test.client'), $tally['url'] . '/increment', $tally['props']))->toBe(401)
        ->and($post($client, $tally['url'] . '/increment', $tally['props']))->toBe(200)
        ->and($client->getCrawler())->toContainElement(Selectors::TALLY_COUNT, 'Tallied 1');
});

it('refuses to render an opted-in component outside a panel page', function (): void {
    $request = Request::create(TablePageController::url('Tables:AlignedColumnsTable'));
    $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
    $this::getContainer()->get('request_stack')->push($request);

    expect(fn(): mixed => $this->renderTwigComponent('Panels:TallyCounter'))
        ->toThrow(static function (RuntimeError $error): void {
            expect($error->getPrevious())->toBeInstanceOf(MissingMandatoryParametersException::class)
                ->and($error->getPrevious()?->getMessage())->toContain('"_sylament_live_prefix"');
        });
});

it('puts a relation manager’s live requests under its owner page’s path', function () use ($read, $post, $admin): void {
    $garden = new Garden('Kitchen');
    $kale = new Seedling('Kale');
    $kale->garden = $garden;
    $this->seed($garden, $kale);
    $client = $this::getContainer()->get('test.client');
    $client->loginUser($admin());
    $manager = $read->call($this, $this->visit("/gated-desk/gardens/{$garden->id}/edit", $client), Selectors::relationManager(SeedlingsRelationManager::class));

    expect($manager['url'])->toBe("/gated-desk/gardens/{$garden->id}/edit/_live/" . SeedlingsRelationManager::getComponentName())
        ->and($post($this::getContainer()->get('test.client'), $manager['url'], $manager['props']))->toBe(401)
        ->and($post($client, $manager['url'], $manager['props']))->toBe(200)
        ->and($client->getCrawler())->toContainElement(TablesSelectors::cell((string) $kale->id, 'name'), 'Kale');
});

it('puts a relation manager its page mounts on a live request under the page’s path', function () use ($load, $read, $post, $admin): void {
    $garden = new Garden('Kitchen');
    $this->seed($garden);
    $client = $this::getContainer()->get('test.client');
    $edit = $load->call($this, $client, "/gated-desk/gardens/{$garden->id}/edit", $admin());

    $client->request('POST', $edit['url'], ['data' => json_encode(['props' => $edit['props'], 'updated' => ['activeRelationManager' => 'plants']], JSON_THROW_ON_ERROR)], server: [
        'HTTP_ACCEPT' => 'application/vnd.live-component+html',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);
    $manager = $read->call($this, new Crawler((string) $client->getResponse()->getContent()), Selectors::relationManager(TaggedPlantsRelationManager::class));

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($manager['url'])->toBe("/gated-desk/gardens/{$garden->id}/edit/_live/" . TaggedPlantsRelationManager::getComponentName())
        ->and($manager['props']['@attributes']['data-sy-page'] ?? null)->toBe("/gated-desk/gardens/{$garden->id}/edit")
        ->and($post($this::getContainer()->get('test.client'), $manager['url'], $manager['props']))->toBe(401)
        ->and($post($client, $manager['url'], $manager['props']))->toBe(200);
});

it('serves a guest the live sidebar and topbar of a public page under its public rule', function (string $selector, string $name) use ($read, $post): void {
    $client = $this::getContainer()->get('test.client');
    $root = $read->call($this, $this->visit('/gated-desk/open-page', $client), $selector);

    expect($root['url'])->toBe('/gated-desk/open-page/_live/' . $name)
        ->and($post($client, $root['url'], $root['props']))->toBe(200);
})->with([
    'the sidebar' => [Selectors::LIVE_SIDEBAR, 'SylamentPanels:LiveSidebar'],
    'the topbar' => [Selectors::LIVE_TOPBAR, 'SylamentPanels:LiveTopbar'],
]);

it('puts the live sidebar and topbar under the page they were drawn on', function (string $selector, string $name) use ($read, $post, $admin): void {
    $client = $this::getContainer()->get('test.client');
    $client->loginUser($admin());
    $root = $read->call($this, $this->visit('/gated-desk/ledger-page', $client), $selector);

    expect($root['url'])->toBe('/gated-desk/ledger-page/_live/' . $name)
        ->and($post($this::getContainer()->get('test.client'), $root['url'], $root['props']))->toBe(401)
        ->and($post($client, $root['url'], $root['props']))->toBe(200);
})->with([
    'the sidebar' => [Selectors::LIVE_SIDEBAR, 'SylamentPanels:LiveSidebar'],
    'the topbar' => [Selectors::LIVE_TOPBAR, 'SylamentPanels:LiveTopbar'],
]);

describe('the global search', function () use ($read, $post, $admin): void {
    /**
     * Posts a search for the term with the props to the URL, as the field's keystroke does, and answers the status.
     *
     * @param array<string, mixed> $props
     */
    $search = static function (KernelBrowser $client, string $url, array $props, string $term): int {
        $client->request('POST', $url, ['data' => json_encode(['props' => $props, 'updated' => ['search' => $term]], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        return $client->getResponse()->getStatusCode();
    };

    it('posts under its panel’s home path, so a guest on a public page of a gated panel meets the panel-wide rule', function () use ($read, $search): void {
        $this->seed(new Garden('Kitchen'));
        $guest = $this::getContainer()->get('test.client');
        $field = $read->call($this, $this->visit('/gated-desk/open-page', $guest), Selectors::GLOBAL_SEARCH);

        expect($field['url'])->toBe('/gated-desk/_live/SylamentPanels:GlobalSearch')
            ->and($field['props']['@attributes']['data-sy-page'] ?? null)->toBe('/gated-desk')
            ->and($search($guest, $field['url'], $field['props'], 'Kitchen'))->toBe(401)
            ->and($search($guest, '/gated-desk/open-page/_live/SylamentPanels:GlobalSearch', $field['props'], 'Kitchen'))->toBe(404)
            ->and($guest->getResponse()->getContent())->not->toContain('Kitchen');
    });

    it('is refused on the host of another panel that answers its panel’s home path, from a page served there too', function () use ($read, $post, $search): void {
        $this->seed(new Garden('Kitchen'));
        $guest = $this::getContainer()->get('test.client');
        $field = $read->call($this, $this->visit('/gated-desk/open-page', $guest), Selectors::GLOBAL_SEARCH);
        $guest->setServerParameter('HTTP_HOST', GatedTwinPanelProvider::DOMAIN);
        $page = $this->visit('/gated-desk/open-page', $guest);
        $served = $read->call($this, $page, Selectors::GLOBAL_SEARCH);
        $open = $read->call($this, $page, Selectors::PAGE . TablesSelectors::LIVE_PROPS);

        expect($search($guest, $field['url'], $field['props'], 'Kitchen'))->toBe(404)
            ->and($guest->getResponse()->getContent())->not->toContain('Kitchen')
            ->and($search($guest, $served['url'], $served['props'], 'Kitchen'))->toBe(404)
            ->and($post($guest, $open['url'] . '/ping', $open['props']))->toBe(200);
    });

    it('runs the admitted user’s search under its panel’s home path', function () use ($read, $search, $admin): void {
        $this->seed(new Garden('Kitchen'));
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($admin());
        $field = $read->call($this, $this->visit('/gated-desk/ledger-page', $client), Selectors::GLOBAL_SEARCH);

        expect($field['url'])->toBe('/gated-desk/_live/SylamentPanels:GlobalSearch')
            ->and($search($client, $field['url'], $field['props'], 'Kitchen'))->toBe(200)
            ->and($client->getCrawler())->toContainElement(Selectors::GLOBAL_SEARCH_RESULT_HEADING, 'Kitchen');
    });

    it('serves a guest the search of a panel no rule gates', function () use ($read, $search): void {
        $this->seed(new Article('Moon landing'));
        $guest = $this::getContainer()->get('test.client');
        $field = $read->call($this, $this->visit('/search/articles', $guest), Selectors::GLOBAL_SEARCH);

        expect($field['url'])->toBe('/search/_live/SylamentPanels:GlobalSearch')
            ->and($search($guest, $field['url'], $field['props'], 'Moon'))->toBe(200)
            ->and($guest->getCrawler())->toContainElement(Selectors::GLOBAL_SEARCH_RESULT_HEADING, 'Moon landing');
    });

    it('posts under its panel’s home path under the prefix the panel routes are imported with', function (string $environment) use ($read, $search): void {
        $this::bootKernel(['environment' => $environment]);
        $client = $this::getContainer()->get('test.client');
        $field = $read->call($this, $this->visit('/en/gated-desk/ledger-page', $client), Selectors::GLOBAL_SEARCH);

        expect($field['url'])->toBe('/en/gated-desk/_live/SylamentPanels:GlobalSearch')
            ->and($field['props']['@attributes']['data-sy-page'] ?? null)->toBe('/en/gated-desk')
            ->and($search($client, $field['url'], $field['props'], 'Kitchen'))->toBe(200);
    })->with([
        'a fixed prefix' => ['prefixed_panel_routes'],
        'the locale' => ['localized_panel_routes'],
    ]);

    it('keeps the permanent field of a spa() panel on one URL and stamp across the pages that draw it', function () use ($read, $search): void {
        $client = $this::getContainer()->get('test.client');
        $fields = array_map(fn(string $page): array => $read->call($this, $this->visit($page, $client), Selectors::GLOBAL_SEARCH), ['/spa/articles', '/spa/notes-page']);

        expect(array_map(static fn(array $field): array => [$field['url'], $field['props']['@attributes']['data-sy-page'] ?? null], $fields))
            ->toBe([['/spa/_live/SylamentPanels:GlobalSearch', '/spa'], ['/spa/_live/SylamentPanels:GlobalSearch', '/spa']])
            ->and($search($client, $fields[0]['url'], $fields[0]['props'], 'Moon'))->toBe(200);
    });

    it('leaves a live component a hook draws inside it under the page that drew it', function () use ($read, $post, $admin): void {
        $container = $this::getContainer();
        $client = $container->get('test.client');
        $client->disableReboot();
        $client->loginUser($admin());
        $twig = $container->get('twig');
        $container->get(PanelRegistry::class)->get('gated-desk')->renderHook('panels::global-search.start', static fn(): string => $twig->createTemplate("{{ component('Panels:TallyCounter') }}")->render());

        $tally = $read->call($this, $this->visit('/gated-desk/ledger-page', $client), Selectors::GLOBAL_SEARCH . ' ' . Selectors::TALLY_COUNTER);

        expect($tally['url'])->toBe('/gated-desk/ledger-page/_live/Panels:TallyCounter')
            ->and($tally['props']['@attributes']['data-sy-page'] ?? null)->toBe('/gated-desk/ledger-page')
            ->and($post($client, $tally['url'] . '/increment', $tally['props']))->toBe(200)
            ->and($client->getCrawler())->toContainElement(Selectors::TALLY_COUNT, 'Tallied 1');
    });
});

describe('the user menu', function () use ($read, $admin): void {
    /**
     * Mounts the menu item named with the props under the URL, as a click on the item does, and answers the status.
     *
     * @param array<string, mixed> $props
     */
    $mount = static function (KernelBrowser $client, string $url, array $props, string $name): int {
        $client->request('POST', $url . '/mountAction', ['data' => json_encode(['props' => $props, 'args' => ['name' => $name]], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        return $client->getResponse()->getStatusCode();
    };

    $bob = static fn(): User => new User('bob@example.com', ['ROLE_USER']);

    it('posts under its panel’s home path, so a signed-in user the panel-wide rule refuses meets it on a public page', function () use ($read, $mount, $bob): void {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($bob());
        $page = $this->visit('/gated-desk/open-page', $client);
        $menu = $read->call($this, $page, Selectors::LIVE_USER_MENU);
        $refused = $mount($client, $menu['url'], $menu['props'], 'ping');
        $hooks = $this::getContainer()->get(HookLog::class)->hooks;

        expect($page->filter(Selectors::LIVE_USER_MENU . ' .sy-pa-user-menu .sy-dropdown-header-label')->text())->toBe('bob@example.com')
            ->and($menu['url'])->toBe('/gated-desk/_live/SylamentPanels:SimpleUserMenu')
            ->and($menu['props']['@attributes']['data-sy-page'] ?? null)->toBe('/gated-desk')
            ->and($refused)->toBe(403)
            ->and($hooks)->toBe([])
            ->and($mount($client, '/gated-desk/open-page/_live/SylamentPanels:SimpleUserMenu', $menu['props'], 'ping'))->toBe(404);
    });

    it('is refused on the host of another panel that answers its panel’s home path', function () use ($read, $mount, $bob): void {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($bob());
        $menu = $read->call($this, $this->visit('/gated-desk/open-page', $client), Selectors::LIVE_USER_MENU);
        $client->setServerParameter('HTTP_HOST', GatedTwinPanelProvider::DOMAIN);

        expect($mount($client, $menu['url'], $menu['props'], 'ping'))->toBe(404)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('runs the admitted user’s menu action under its panel’s home path, from a public page too', function () use ($read, $mount, $admin): void {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($admin());
        $menu = $read->call($this, $this->visit('/gated-desk/open-page', $client), Selectors::LIVE_USER_MENU);

        expect($mount($client, $menu['url'], $menu['props'], 'ping'))->toBe(200)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['ping']);
    });

    it('draws a guest no live menu, and refuses a guest the replay of a signed-in user’s', function () use ($read, $mount, $admin): void {
        $guest = $this::getContainer()->get('test.client');
        $page = $this->visit('/gated-desk/open-page', $guest);

        $client = $this::getContainer()->get('test.client');
        $client->loginUser($admin());
        $menu = $read->call($this, $this->visit('/gated-desk/open-page', $client), Selectors::LIVE_USER_MENU);

        expect($page->filter(Selectors::LIVE_USER_MENU))->toHaveCount(0)
            ->and($page->filter('.sy-pa-user-menu .sy-dropdown-header'))->toHaveCount(0)
            ->and($mount($guest, $menu['url'], $menu['props'], 'ping'))->toBe(401)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('leaves no menu action to the live sidebar and topbar of a public page', function (string $selector) use ($read, $mount, $bob): void {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($bob());
        $shell = $read->call($this, $this->visit('/gated-desk/open-page', $client), $selector);
        $mount($client, $shell['url'], $shell['props'], 'ping');

        expect($client->getResponse()->isSuccessful())->toBeFalse()
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    })->with([
        'the sidebar' => [Selectors::LIVE_SIDEBAR],
        'the topbar' => [Selectors::LIVE_TOPBAR],
    ]);
});

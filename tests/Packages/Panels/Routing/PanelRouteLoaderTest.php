<?php

declare(strict_types=1);

use Sylament\Panels\Controllers\PageController;
use Sylament\Panels\Controllers\RedirectToHomeController;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Pages\PageRegistration;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Schemas\Identity\RecordKey;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Panels\GatedDesk\RootDeskPage;
use Sylament\Tests\Fixtures\Panels\Pages\SluggedSettingsPage;
use Sylament\Tests\Fixtures\Panels\PanelTrackingFilterableTable;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditArticle;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListArticles;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\PreviewSeparatedPath;
use Sylament\Tests\Fixtures\Panels\Resources\SeparatedPathResource;
use Sylament\Tests\Fixtures\Panels\RoutingImportedController;
use Sylament\Tests\Fixtures\Panels\RoutingPanelProvider;
use Sylament\Tests\Fixtures\Panels\RoutingReportController;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/*
 * A panel the loader refuses, or one shaped only for its join, is built inline over a registry of
 * its own: a panel the loader refuses can never join the kernel's, whose every route build it
 * would break.
 */

it("mounts every page of a panel as a GET route at the panel's path, which PageController serves for that page", function (): void {
    $routes = $this::getContainer()->get('router')->getRouteCollection();
    $settings = $routes->get('sylament.panel-routing.pages.settings');

    expect($settings?->getPath())->toBe('/panel-routing/settings')
        ->and($settings?->getMethods())->toBe(['GET'])
        ->and($settings?->getDefaults())->toBe(['_controller' => PageController::class, '_sylament_panel' => 'panel-routing', '_sylament_page' => SluggedSettingsPage::class])
        ->and($routes->get('sylament.panel-routing.pages.dashboard')?->getPath())->toBe('/panel-routing');
});

it("mounts every page of a resource under the resource's slug, by the key it is registered under", function (): void {
    $router = $this::getContainer()->get('router');
    $edit = $router->getRouteCollection()->get('sylament.admin.resources.articles.edit');

    expect($router->generate('sylament.admin.resources.articles.index'))->toBe('/admin/articles')
        ->and($router->generate('sylament.admin.resources.articles.create'))->toBe('/admin/articles/create')
        ->and($router->generate('sylament.admin.resources.articles.edit', ['record' => 12]))->toBe('/admin/articles/12/edit')
        ->and($edit?->getMethods())->toBe(['GET'])
        ->and($edit?->getDefaults())->toBe(['_controller' => PageController::class, '_sylament_panel' => 'admin', '_sylament_page' => EditArticle::class]);
});

it('narrows a record placeholder a separator follows, so a key spelling that separator generates a URL that matches back', function (string $route, string $key): void {
    $router = $this::getContainer()->get('router');

    $url = $router->generate("sylament.panel-routing.resources.previews.{$route}", ['record' => $key]);

    expect($router->getRouteCollection()->get("sylament.panel-routing.resources.previews.{$route}")?->getRequirements())->toBe(['record' => '[^/]+'])
        ->and($router->match($url))->toMatchArray(['_route' => "sylament.panel-routing.resources.previews.{$route}", 'record' => $key]);
})->with([
    'a dash, in a slug' => ['dashed', 'spring-sale'],
    'a tilde, in a composite key' => fn(): array => ['tilded', RecordKey::of($this->entityManager(), new OrderLine(order: 7, line: 2))],
    'a dot, in a file name' => ['dotted', 'report.v2'],
]);

it('leaves a record placeholder a slash or a second placeholder follows to the default pattern, which splits at the first separator', function (): void {
    $router = $this::getContainer()->get('router');
    $routes = $router->getRouteCollection();

    expect($routes->get('sylament.panel-routing.resources.previews.edit')?->getRequirements())->toBe([])
        ->and($routes->get('sylament.panel-routing.resources.previews.localized')?->getRequirements())->toBe([])
        ->and($router->match('/panel-routing/previews/5-en-GB'))->toMatchArray(['_route' => 'sylament.panel-routing.resources.previews.localized', 'record' => '5', 'locale' => 'en-GB']);
});

it('joins the panel, resource and page paths with exactly one slash, at the site root too', function (): void {
    $settings = new class extends Page {
        protected static ?string $slug = 'settings';
    };
    $slashless = new class extends Resource {
        protected static ?string $recordClass = Article::class;

        protected static ?string $slug = 'notes';

        public function getPages(): array
        {
            return ['edit' => EditArticle::route('{record}/edit')];
        }
    };
    $root = new class ($settings::class) extends PanelProvider {
        public function __construct(private readonly string $page) {}

        public function panel(Panel $panel): Panel
        {
            return $panel->id('panel-root')->pages([Dashboard::class, $this->page]);
        }
    };
    $trailing = new class ($settings::class, $slashless::class) extends PanelProvider {
        public function __construct(private readonly string $page, private readonly string $resource) {}

        public function panel(Panel $panel): Panel
        {
            return $panel->id('panel-trailing')->path('panel-trailing/')->pages([Dashboard::class, $this->page])->resources([$this->resource]);
        }
    };

    $routes = $this->loadPanelRoutes(new PanelRegistry([$root, $trailing]), new ResourceRegistry(new ServiceLocator([$slashless::class => fn(): Resource => $slashless])));

    expect($routes->get('sylament.panel-root.pages.dashboard')?->getPath())->toBe('/')
        ->and($routes->get('sylament.panel-root.pages.settings')?->getPath())->toBe('/settings')
        ->and($routes->get('sylament.panel-trailing.pages.dashboard')?->getPath())->toBe('/panel-trailing')
        ->and($routes->get('sylament.panel-trailing.pages.settings')?->getPath())->toBe('/panel-trailing/settings')
        ->and($routes->get('sylament.panel-trailing.resources.notes.edit')?->getPath())->toBe('/panel-trailing/notes/{record}/edit');
});

it('tracks the file of every page, resource and provider the routes derive from', function (): void {
    $routes = $this->loadPanelRoutes(new PanelRegistry([new RoutingPanelProvider()]), $this::getContainer()->get(ResourceRegistry::class));

    $files = array_map(
        static fn(FileResource $file): string => $file->getResource(),
        array_filter($routes->getResources(), static fn(object $resource): bool => $resource instanceof FileResource),
    );

    expect($files)->toContain(
        new ReflectionClass(RoutingPanelProvider::class)->getFileName(),
        new ReflectionClass(SluggedSettingsPage::class)->getFileName(),
        new ReflectionClass(SeparatedPathResource::class)->getFileName(),
        new ReflectionClass(PreviewSeparatedPath::class)->getFileName(),
    );
});

it('refuses an entry that is not the class it is registered as', function (string $message, Closure $mount): void {
    expect($mount)->toThrow(LogicException::class, $message);
})->with([
    'a pages() entry' => fn(): array => [
        sprintf('The pages() entry "stdClass" on panel "panel-stray-page" is not a %s subclass.', Page::class),
        fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([new class extends PanelProvider {
            public function panel(Panel $panel): Panel
            {
                return $panel->id('panel-stray-page')->pages([stdClass::class]);
            }
        }]), new ResourceRegistry(new ServiceLocator([]))),
    ],
    'a resources() entry' => fn(): array => [
        sprintf('The resources() entry "stdClass" on panel "panel-stray-resource" is not a %s subclass.', Resource::class),
        fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([new class extends PanelProvider {
            public function panel(Panel $panel): Panel
            {
                return $panel->id('panel-stray-resource')->resources([stdClass::class]);
            }
        }]), new ResourceRegistry(new ServiceLocator([]))),
    ],
    "a resource's getPages() entry" => function (): array {
        $resource = new class extends Resource {
            protected static ?string $recordClass = Article::class;

            protected static ?string $slug = 'strays';

            public function getPages(): array
            {
                return ['index' => new PageRegistration(stdClass::class, '/')];
            }
        };
        $provider = new class ($resource::class) extends PanelProvider {
            public function __construct(private readonly string $resource) {}

            public function panel(Panel $panel): Panel
            {
                return $panel->id('panel-stray-registration')->resources([$this->resource]);
            }
        };

        return [
            'The getPages() entry "stdClass" on resource "',
            fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([$resource::class => fn(): Resource => $resource]))),
        ];
    },
]);

it('refuses a second mount deriving a route name another already holds, naming both', function (string $message, Closure $mount): void {
    expect($mount)->toThrow(LogicException::class, $message);
})->with([
    'two pages sharing a slug' => function (): array {
        $first = new class extends Page {
            protected static ?string $slug = 'settings';
        };
        $second = new class extends Page {
            protected static ?string $slug = 'settings';
        };
        $provider = new class ([$first::class, $second::class]) extends PanelProvider {
            /**
             * @param list<class-string<Page>> $pages
             */
            public function __construct(private readonly array $pages) {}

            public function panel(Panel $panel): Panel
            {
                return $panel->id('panel-twin-pages')->pages($this->pages);
            }
        };

        return [
            sprintf('The route name "sylament.panel-twin-pages.pages.settings" is already mounted by page %s — page %s derives the same name.', $first::class, $second::class),
            fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([]))),
        ];
    },
    'two resources sharing a slug' => function (): array {
        $articles = $this::getContainer()->get(ResourceRegistry::class)->get(ArticleResource::class);
        $twin = new class extends Resource {
            protected static ?string $recordClass = Article::class;

            protected static ?string $slug = 'articles';

            public function getPages(): array
            {
                return ['index' => ListArticles::route('/')];
            }
        };
        $provider = new class ($twin::class) extends PanelProvider {
            public function __construct(private readonly string $twin) {}

            public function panel(Panel $panel): Panel
            {
                return $panel->id('panel-twin-resources')->resources([ArticleResource::class, $this->twin]);
            }
        };

        return [
            sprintf('The route name "sylament.panel-twin-resources.resources.articles.index" is already mounted by resource page %s (%s) — resource page %s (', ListArticles::class, ArticleResource::class, ListArticles::class),
            fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([
                ArticleResource::class => fn(): Resource => $articles,
                $twin::class => fn(): Resource => $twin,
            ]))),
        ];
    },
]);

it('refuses a second mount at the literal path another derived mount holds, naming both', function (string $message, Closure $mount): void {
    expect($mount)->toThrow(LogicException::class, $message);
})->with([
    'two pages at one path' => function (): array {
        $first = new class extends Page {
            protected static ?string $slug = 'reports';
        };
        $second = new class extends Page {
            protected static ?string $slug = 'archive';

            public static function getRoutePath(): string
            {
                return '/reports';
            }
        };
        $provider = new class ([$first::class, $second::class]) extends PanelProvider {
            /**
             * @param list<class-string<Page>> $pages
             */
            public function __construct(private readonly array $pages) {}

            public function panel(Panel $panel): Panel
            {
                return $panel->id('panel-twin-paths')->pages($this->pages);
            }
        };

        return [
            sprintf('page %s and page %s both mount at "/reports" on panel "panel-twin-paths"; give one a different $slug or $routePath.', $first::class, $second::class),
            fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([]))),
        ];
    },
    'a page and a resource index' => function (): array {
        $articles = $this::getContainer()->get(ResourceRegistry::class)->get(ArticleResource::class);
        $page = new class extends Page {
            protected static ?string $slug = 'articles';
        };
        $provider = new class ($page::class) extends PanelProvider {
            public function __construct(private readonly string $page) {}

            public function panel(Panel $panel): Panel
            {
                return $panel->id('panel-page-over-resource')->pages([$this->page])->resources([ArticleResource::class]);
            }
        };

        return [
            sprintf('page %s and resource page %s (%s) both mount at "/articles" on panel "panel-page-over-resource"; give one a different $slug or $routePath.', $page::class, ListArticles::class, ArticleResource::class),
            fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([ArticleResource::class => fn(): Resource => $articles]))),
        ];
    },
]);

it('refuses a placeholder the page can mount through neither a mount() parameter nor a public property, taking an inline requirement raw', function (): void {
    $mounted = new class extends Page {
        protected static ?string $slug = 'mounted';

        public static function getRoutePath(): string
        {
            return '/{code}';
        }

        public function mount(string $code): void {}
    };
    $hydrated = new class extends Page {
        public ?string $code = null;

        protected static ?string $slug = 'hydrated';

        public static function getRoutePath(): string
        {
            return '/hydrated/{code}';
        }
    };
    $ghost = new class extends Page {
        protected static ?string $slug = 'ghost';

        public static function getRoutePath(): string
        {
            return '/{ghost}';
        }
    };
    $inline = new class extends Page {
        protected static ?string $slug = 'inline';

        public static function getRoutePath(): string
        {
            return '/{record<\d+>}';
        }

        public function mount(int|string $record): void {}
    };
    $mount = fn(string ...$pages): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([new class ($pages) extends PanelProvider {
        /**
         * @param list<class-string<Page>> $pages
         */
        public function __construct(private readonly array $pages) {}

        public function panel(Panel $panel): Panel
        {
            return $panel->id('panel-placeholders')->path('panel-placeholders')->pages($this->pages);
        }
    }]), new ResourceRegistry(new ServiceLocator([])));

    expect($mount($mounted::class, $hydrated::class)->get('sylament.panel-placeholders.pages.hydrated')?->getPath())->toBe('/panel-placeholders/hydrated/{code}')
        ->and(fn(): RouteCollection => $mount($ghost::class))->toThrow(
            LogicException::class,
            sprintf('Page "%s" is mounted at "/panel-placeholders/{ghost}" with the route parameter "{ghost}" its mount() does not declare and no public property of that name accepts.', $ghost::class),
        )
        ->and(fn(): RouteCollection => $mount($inline::class))->toThrow(LogicException::class, 'with the route parameter "{record<\d+>}" its mount() does not declare');
});

describe('domains', function (): void {
    it('binds the routes of a panel on one domain to its host under unchanged names, and mounts one set per domain, each named after it, for a panel on two', function (): void {
        $routes = $this::getContainer()->get('router')->getRouteCollection();

        expect($routes->get('sylament.routing-host.pages.dashboard')?->getHost())->toBe('host.routing.test')
            ->and($routes->get('sylament.routing-domains.a.routing.test.pages.dashboard')?->getHost())->toBe('a.routing.test')
            ->and($routes->get('sylament.routing-domains.b.routing.test.pages.dashboard')?->getHost())->toBe('b.routing.test')
            ->and($routes->get('sylament.routing-domains.b.routing.test.resources.articles.edit')?->getPath())->toBe('/routing-domains/articles/{record}/edit')
            ->and($routes->get('sylament.routing-domains.pages.dashboard'))->toBeNull()
            ->and($routes->get('sylament.panel-routing.pages.settings')?->getHost())->toBe('');
    });

    it('mounts a panel on a domain before a panel on none, so a domainless panel registered first never shadows it', function (): void {
        $domainless = new class extends PanelProvider {
            public function panel(Panel $panel): Panel
            {
                return $panel->id('routing-anywhere')->pages([Dashboard::class]);
            }
        };
        $hosted = new class extends PanelProvider {
            public function panel(Panel $panel): Panel
            {
                return $panel->id('routing-hosted')->domain('a.routing.test')->pages([Dashboard::class]);
            }
        };

        $routes = $this->loadPanelRoutes(new PanelRegistry([$domainless, $hosted]), new ResourceRegistry(new ServiceLocator([])));

        expect(new UrlMatcher($routes, new RequestContext(host: 'a.routing.test'))->match('/')['_sylament_panel'])->toBe('routing-hosted')
            ->and(new UrlMatcher($routes, new RequestContext(host: 'localhost'))->match('/')['_sylament_panel'])->toBe('routing-anywhere');
    });

    it('refuses two panels on one host and path', function (?string $first, ?string $second): void {
        $twin = static fn(string $id, ?string $domain): PanelProvider => new class ($id, $domain) extends PanelProvider {
            public function __construct(private readonly string $id, private readonly ?string $domain) {}

            public function panel(Panel $panel): Panel
            {
                return $panel->id($this->id)->path('routing-twins/')->domain($this->domain)->pages([Dashboard::class]);
            }
        };

        expect(fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([$twin('routing-first', $first), $twin('routing-second', $second)]), new ResourceRegistry(new ServiceLocator([]))))->toThrow(
            LogicException::class,
            sprintf('Panels "routing-first" and "routing-second" both mount at "/routing-twins" on %s: give one of them another path() or domain().', $first === null ? 'every host' : 'host "a.routing.test"'),
        );
    })->with([
        'on no domain' => [null, null],
        'on one domain, spelled in another case' => ['a.routing.test', 'A.routing.test'],
    ]);
});

describe('routes of its own', function (): void {
    it("mounts a panel's own routes before its pages, under its name, path, domains and panel, a root route of its own taking the home route's place under its name", function (): void {
        $routes = $this->loadPanelRoutes(new PanelRegistry([new class extends PanelProvider {
            public function panel(Panel $panel): Panel
            {
                return $panel->id('routing-own')->path('routing-own')->domains(['a.routing.test', 'b.routing.test'])->pages([SluggedSettingsPage::class])->routes(static function (RoutingConfigurator $routes, Panel $panel): void {
                    $routes->add('export', '/export')->controller('export')->methods(['POST'])
                        ->add('overview', '/')->controller('overview')->defaults(['_sylament_panel' => 'another']);
                });
            }
        }]), new ResourceRegistry(new ServiceLocator([])));

        expect(array_keys($routes->all()))->toBe([
            'sylament.routing-own.a.routing.test.export',
            'sylament.routing-own.a.routing.test.overview',
            'sylament.routing-own.a.routing.test.pages.settings',
            'sylament.routing-own.b.routing.test.export',
            'sylament.routing-own.b.routing.test.overview',
            'sylament.routing-own.b.routing.test.pages.settings',
            SylamentPanelsBundle::LIVE_ROUTE,
        ])
            ->and(array_map(static fn(string $domain): ?string => $routes->getAlias("sylament.routing-own.{$domain}.home")?->getId(), ['a.routing.test', 'b.routing.test']))
            ->toBe(['sylament.routing-own.a.routing.test.overview', 'sylament.routing-own.b.routing.test.overview'])
            ->and($routes->get('sylament.routing-own.b.routing.test.export')?->getPath())->toBe('/routing-own/export')
            ->and($routes->get('sylament.routing-own.b.routing.test.export')?->getHost())->toBe('b.routing.test')
            ->and($routes->get('sylament.routing-own.b.routing.test.export')?->getDefaults())->toBe(['_controller' => 'export', '_sylament_panel' => 'routing-own'])
            ->and($routes->get('sylament.routing-own.a.routing.test.overview')?->getPath())->toBe('/routing-own')
            ->and($routes->get('sylament.routing-own.a.routing.test.overview')?->getDefault('_sylament_panel'))->toBe('routing-own');
    });

    it("refuses a route of its own sharing a page's name, or its path and method", function (string $message, Closure $routes): void {
        expect(fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([new class ($routes) extends PanelProvider {
            public function __construct(private readonly Closure $routes) {}

            public function panel(Panel $panel): Panel
            {
                return $panel->id('routing-clash')->path('routing-clash')->pages([SluggedSettingsPage::class])->routes($this->routes);
            }
        }]), new ResourceRegistry(new ServiceLocator([]))))->toThrow(LogicException::class, $message);
    })->with([
        "a page's name" => [
            sprintf('The route name "sylament.routing-clash.pages.settings" is already mounted by a routes() closure of panel "routing-clash" — page %s derives the same name.', SluggedSettingsPage::class),
            static function (RoutingConfigurator $routes): void {
                $routes->add('pages.settings', '/settings-report')->controller('report');
            },
        ],
        "a page's path and method" => [
            sprintf('The route "sylament.routing-clash.report" a routes() closure of panel "routing-clash" mounts answers GET at "/routing-clash/settings", where page %s is mounted: give it another path or method.', SluggedSettingsPage::class),
            static function (RoutingConfigurator $routes): void {
                $routes->add('report', '/settings')->controller('report');
            },
        ],
    ]);

    it("imports a controller's attribute routes through the configurator, as the closure's own", function (): void {
        $routes = $this::getContainer()->get('router')->getRouteCollection();

        expect($routes->get('sylament.routing-host.imported')?->getPath())->toBe('/routing-host/imported')
            ->and($routes->get('sylament.routing-host.imported')?->getHost())->toBe('host.routing.test')
            ->and($routes->get('sylament.routing-host.imported')?->getDefaults())->toBe(['_controller' => RoutingImportedController::class, '_sylament_panel' => 'routing-host']);
    });

    it('tracks the file of every routes() closure, since the routes derive from its body', function (): void {
        $routes = $this::getContainer()->get('router')->getRouteCollection();

        expect(array_map(static fn(FileResource $file): string => $file->getResource(), array_filter($routes->getResources(), static fn(object $resource): bool => $resource instanceof FileResource)))
            ->toContain(new ReflectionClass(RoutingReportController::class)->getFileName());
    });
});

describe('the home route', function (): void {
    it("mounts the home route at a panel's root, after its pages, only when no page sits there, and aliases it to the page that does", function (): void {
        $routes = $this::getContainer()->get('router')->getRouteCollection();
        $names = array_keys($routes->all());

        expect($routes->get('sylament.routing-home.home')?->getPath())->toBe('/routing-home')
            ->and($routes->get('sylament.routing-home.home')?->getDefaults())->toBe(['_controller' => RedirectToHomeController::class, '_sylament_panel' => 'routing-home'])
            ->and(array_search('sylament.routing-home.home', $names, true))->toBe(array_search('sylament.routing-home.pages.notes-page', $names, true) + 1)
            ->and($routes->getAlias('sylament.routing-domains.b.routing.test.home')?->getId())->toBe('sylament.routing-domains.b.routing.test.pages.dashboard')
            ->and($routes->getAlias('sylament.panel-routing.home')?->getId())->toBe('sylament.panel-routing.pages.dashboard')
            ->and($this::getContainer()->get('router')->generate('sylament.panel-routing.home'))->toBe('/panel-routing');
    });

    it("refuses a route of the panel's own named home beside a page at its root", function (): void {
        $provider = new class extends PanelProvider {
            public function panel(Panel $panel): Panel
            {
                return $panel->id('routing-home-clash')->pages([Dashboard::class])->routes(static function (RoutingConfigurator $routes): void {
                    $routes->add('home', '/start')->controller('start');
                });
            }
        };

        expect(fn(): RouteCollection => $this->loadPanelRoutes(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([]))))
            ->toThrow(LogicException::class, 'The route name "sylament.routing-home-clash.home" is already mounted by a routes() closure of panel "routing-home-clash" — the home route of panel "routing-home-clash" derives the same name.');
    });
});

describe('the live route', function (): void {
    it('serves the live requests of a page at the site root', function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->setServerParameter('HTTP_HOST', 'root-desk.localhost');

        $page = $this->visit('/', $client);
        $url = $page->filter(Selectors::PAGE . TablesSelectors::LIVE_PROPS)->attr('data-live-url-value');
        $client->request('POST', $url . '/ping', ['data' => json_encode(['props' => $this::renderedLiveProps($page)], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
        $ping = [$client->getResponse()->getStatusCode(), $client->getResponse()->getContent()];

        $this->createLiveComponent(PanelTrackingFilterableTable::class, client: $client)->refresh();

        expect($url)->toBe('/_live/' . RootDeskPage::getComponentName())
            ->and($ping[0])->toBe(200)
            ->and($ping[1])->toContain('pinged by nobody')
            ->and($client->getRequest()->getHttpHost())->toBe('root-desk.localhost')
            ->and($client->getRequest()->getPathInfo())->toStartWith('/_components/Panels:PanelTrackingFilterableTable')
            ->and($client->getResponse()->getStatusCode())->toBe(200);
    });

    it("claims for live requests only the paths under a panel's path, every path once a panel sits at the root", function (): void {
        $desk = static fn(string $id, string $path): PanelProvider => new class ($id, $path) extends PanelProvider {
            public function __construct(private readonly string $id, private readonly string $path) {}

            public function panel(Panel $panel): Panel
            {
                return $panel->id($this->id)->path($this->path)->pages([Dashboard::class]);
            }
        };
        $resources = new ResourceRegistry(new ServiceLocator([]));
        $live = static function (RouteCollection $routes, string $path): ?string {
            try {
                $match = new UrlMatcher($routes, new RequestContext(method: 'POST'))->match($path);
            } catch (ResourceNotFoundException) {
                return null;
            }

            return $match['_route'] === SylamentPanelsBundle::LIVE_ROUTE ? $match[PanelRouteLoader::LIVE_PREFIX] : null;
        };

        $nested = $this->loadPanelRoutes(new PanelRegistry([$desk('live-desk', 'desk'), $desk('live-annex', 'desk/annex')]), $resources);
        $rooted = $this->loadPanelRoutes(new PanelRegistry([$desk('live-desk', 'desk'), $desk('live-root', '')]), $resources);

        expect($live($nested, '/desk/_live/Panel:Page'))->toBe('desk/_live')
            ->and($live($nested, '/desk/ledger/7/edit/_live/Panel:Page/save'))->toBe('desk/ledger/7/edit/_live')
            ->and($live($nested, '/desk/annex/_live/Panel:Page'))->toBe('desk/annex/_live')
            ->and($live($nested, '/desks/_live/Panel:Page'))->toBeNull()
            ->and($live($nested, '/blog/_live/Panel:Page'))->toBeNull()
            ->and($live($nested, '/_live/Panel:Page'))->toBeNull()
            ->and($live($rooted, '/_live/Panel:Page'))->toBe('_live')
            ->and($live($rooted, '/blog/_live/Panel:Page'))->toBe('blog/_live');
    });
});

describe('the account pages', function (): void {
    beforeEach(function (): void {
        // The routes of one panel, on a kernel that lacks what a case names: the loader only asks whether each service exists.
        $this->loadPanel = fn(Closure $configure, bool $hasSecurityBundle = true, bool $hasRateLimiter = true, bool $hasMailer = true): RouteCollection => new PanelRouteLoader(
            new PanelRegistry([new class ($configure) extends PanelProvider {
                public function __construct(private readonly Closure $configure) {}

                public function panel(Panel $panel): Panel
                {
                    return ($this->configure)($panel->id('members')->path('members'));
                }
            }]),
            new ResourceRegistry(new ServiceLocator([])),
            $this::getContainer()->get('routing.loader.php'),
            'test',
            $hasSecurityBundle,
            $hasRateLimiter ? static fn(): null => null : null,
            $hasMailer ? static fn(): null => null : null,
        )();
        $this->authRoutes = static fn(RouteCollection $routes, string $panel): array => array_filter(
            array_map(static fn(Route $route): array => [$route->getPath(), $route->getMethods()], $routes->all()),
            static fn(string $name): bool => str_starts_with($name, "sylament.{$panel}.auth."),
            ARRAY_FILTER_USE_KEY,
        );
    });

    it("mounts the account pages a panel switches on, at Filament's paths and the slugs it sets", function (): void {
        $routes = $this::getContainer()->get('router')->getRouteCollection();
        $slugged = ($this->loadPanel)(static fn(Panel $panel): Panel => $panel
            ->registration()->registrationRouteSlug('sign-up')
            ->passwordReset()->passwordResetRoutePrefix('recovery')->requestPasswordResetRouteSlug('ask')->resetPasswordRouteSlug('choose')
            ->emailVerification()->emailVerificationRoutePrefix('address')->emailVerificationPromptRouteSlug('wait')->emailVerificationRouteSlug('confirm')
            ->emailChangeVerification()->emailChangeVerificationRoutePrefix('')->emailChangeVerificationRouteSlug('accept'));

        expect(($this->authRoutes)($routes, 'account-desk'))->toBe([
            'sylament.account-desk.auth.login' => ['/account-desk/login', ['GET', 'POST']],
            'sylament.account-desk.auth.logout' => ['/account-desk/logout', ['POST']],
            'sylament.account-desk.auth.password-reset.request' => ['/account-desk/password-reset/request', ['GET']],
            'sylament.account-desk.auth.password-reset.reset' => ['/account-desk/password-reset/reset', ['GET']],
            'sylament.account-desk.auth.register' => ['/account-desk/register', ['GET']],
            'sylament.account-desk.auth.profile' => ['/account-desk/profile', ['GET']],
            'sylament.account-desk.auth.email-verification.prompt' => ['/account-desk/email-verification/prompt', ['GET']],
            'sylament.account-desk.auth.email-verification.verify' => ['/account-desk/email-verification/verify', ['GET']],
            'sylament.account-desk.auth.email-change-verification.verify' => ['/account-desk/email-change-verification/verify', ['GET']],
            'sylament.account-desk.auth.email-change-verification.block-verification' => ['/account-desk/email-change-verification/verify/block', ['GET']],
        ])
            ->and(array_column(($this->authRoutes)($slugged, 'members'), 0))->toBe([
                '/members/recovery/ask',
                '/members/recovery/choose',
                '/members/sign-up',
                '/members/address/wait',
                '/members/address/confirm',
                '/members/accept',
                '/members/accept/block',
            ])
            ->and(($this->authRoutes)($routes, 'pages'))->toBe([]);
    });

    it('refuses a closure as an account page', function (): void {
        expect(fn(): RouteCollection => ($this->loadPanel)(static fn(Panel $panel): Panel => $panel->passwordReset(resetAction: static fn(): null => null)))
            ->toThrow(LogicException::class, 'The passwordReset() reset action of panel "members" has to name a page class or a controller');
    });

    it('refuses a profile page that is no page class', function (): void {
        expect(fn(): RouteCollection => ($this->loadPanel)(static fn(Panel $panel): Panel => $panel->profile(stdClass::class)))
            ->toThrow(LogicException::class, sprintf('The profile() page "stdClass" on panel "members" is not a %s subclass.', Page::class));
    });

    it('refuses a placeholder the account page cannot mount', function (): void {
        expect(fn(): RouteCollection => ($this->loadPanel)(static fn(Panel $panel): Panel => $panel->registration()->registrationRouteSlug('register/{invitation}')))
            ->toThrow(LogicException::class, 'is mounted at "/members/register/{invitation}" with the route parameter "{invitation}" its mount() does not declare');
    });

    it('throws naming the package an account page needs', function (array $missing, string $package, array $needing): void {
        $calls = [
            'registration()' => static fn(Panel $panel): Panel => $panel->registration(),
            'passwordReset()' => static fn(Panel $panel): Panel => $panel->passwordReset(),
            'emailVerification()' => static fn(Panel $panel): Panel => $panel->emailVerification(),
            'emailChangeVerification()' => static fn(Panel $panel): Panel => $panel->emailChangeVerification(),
            'profile()' => static fn(Panel $panel): Panel => $panel->profile(),
        ];

        foreach ($calls as $call => $configure) {
            $load = fn(): RouteCollection => ($this->loadPanel)($configure, ...$missing);

            in_array($call, $needing, true)
                ? expect($load)->toThrow(static function (LogicException $exception) use ($call, $package): void {
                    expect($exception->getMessage())->toStartWith("Panel \"members\" calls {$call}, ")->toContain($package);
                })
                : expect(($this->authRoutes)($load(), 'members'))->not->toBe([]);
        }

        expect(($this->authRoutes)(($this->loadPanel)(static fn(Panel $panel): Panel => $panel, ...$missing), 'members'))->toBe([]);
    })->with([
        'SecurityBundle, for all five' => [['hasSecurityBundle' => false], 'symfony/security-bundle', ['registration()', 'passwordReset()', 'emailVerification()', 'emailChangeVerification()', 'profile()']],
        'the rate limiter, for all five' => [['hasRateLimiter' => false], 'symfony/rate-limiter', ['registration()', 'passwordReset()', 'emailVerification()', 'emailChangeVerification()', 'profile()']],
        'the mailer, for the three that send links' => [['hasMailer' => false], 'symfony/mailer', ['passwordReset()', 'emailVerification()', 'emailChangeVerification()']],
    ]);
});

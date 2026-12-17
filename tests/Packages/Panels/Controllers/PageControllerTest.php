<?php

declare(strict_types=1);

use Sylament\Panels\Controllers\PageController;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Notifications\NotifyingHost;
use Sylament\Tests\Fixtures\Notifications\Selectors as NotificationsSelectors;
use Sylament\Tests\Fixtures\Panels\Pages\BootedTextPage;
use Sylament\Tests\Fixtures\Panels\Pages\MistypedWidthPage;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Panels\Pages\ThirdLayoutPage;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Error\RuntimeError;

describe('document', function (): void {
    it("renders an ordinary page inside the panel's shell, at the panel's default width", function (): void {
        $page = $this->visit('/panel-routing/settings');

        expect($page->filter(Selectors::NAVIGATION)->count())->toBe(1)
            ->and($page->filter(Selectors::SIMPLE_LAYOUT)->count())->toBe(0)
            ->and($page->filter(Selectors::contentWidth('7xl') . ' ' . Selectors::PAGE)->count())->toBe(1);
    });

    it("carries a simple page's attributes on the document body", function (): void {
        expect($this->visit('/panel-routing/sign-in')->filter('body')->attr('data-screen'))->toBe('sign-in');
    });

    it("stamps the theme and the sidebar's stored state from storage in a head script each, and writes no script in the body", function (): void {
        $page = $this->visit('/panel-routing');
        $count = fn(string $key): int => $page->filter('head script')->reduce(fn(Crawler $script): bool => str_contains($script->text(), $key))->count();

        expect([$count('sylament.theme'), $count('sylament.panels.sidebar.desktopOpen')])->toBe([1, 1])
            ->and($page->filter('body script')->count())->toBe(0);
    });

    it('writes the theme script, then the sidebar script, ahead of the stylesheet, so the first paint is already themed and collapsed', function (): void {
        $this::bootKernel(['environment' => 'registered_colors']);

        $head = $this->visit('/panel-routing')->filter('head > script, head > style')->each(
            fn(Crawler $element): string => match (true) {
                $element->nodeName() === 'style' => 'style',
                str_contains($element->text(), 'sylament.theme') => 'theme',
                str_contains($element->text(), 'sylament.panels.sidebar.desktopOpen') => 'sidebar',
                default => 'other script',
            },
        );

        expect(array_slice(array_values(array_unique($head)), 0, 3))->toBe(['theme', 'sidebar', 'style']);
    });

    it('tells the sidebar script whether the panel collapses its sidebar on a wide screen', function (): void {
        $collapsible = fn(string $uri): ?string => $this->visit($uri)->filter('head script[data-collapsible]')->attr('data-collapsible');

        expect([$collapsible('/panel-routing'), $collapsible('/panel-rail/notes-page'), $collapsible('/panel-topbarless')])->toBe(['false', 'true', 'true']);
    });

    it('hands the page to a layout component it names, with the layout contract', function (): void {
        $kiosk = $this->visit('/panel-routing/kiosk')->filter('body > .fixture-kiosk-layout');

        expect($kiosk->filter(Selectors::PAGE))->toHaveCount(1)
            ->and($kiosk->attr('data-panel'))->toBe('panel-routing')
            ->and($kiosk->attr('data-width'))->toBe('sy-width-7xl')
            ->and($kiosk->attr('data-scopes'))->toBe(ThirdLayoutPage::class);
    });

    it('fails a page naming a layout no component registers', function (): void {
        expect(fn(): mixed => $this->visit('/panel-routing/missing-layout'))->toThrow(RuntimeError::class, 'Unknown component "App:MissingLayout"');
    });

    it('nonces the two head scripts, the importmap and the palette styles under a CSP bundle', function (): void {
        $this::bootKernel(['environment' => 'csp']);

        $head = $this->visit('/panel-routing')->filter('head');
        $script = '[nonce="fixture-script-nonce"]';

        expect($head->filter('script' . $script)->reduce(fn(Crawler $script): bool => str_contains($script->text(), 'sylament.theme')))->toHaveCount(1)
            ->and($head->filter('script' . $script)->reduce(fn(Crawler $script): bool => str_contains($script->text(), 'sylament.panels.sidebar.desktopOpen')))->toHaveCount(1)
            ->and($head->filter('script[type="importmap"]' . $script))->toHaveCount(1)
            ->and($head->filter('script[type="module"]' . $script))->toHaveCount(1)
            ->and($head->filter('style[nonce="fixture-style-nonce"]'))->toHaveCount(2)
            ->and($head->filter('script:not(' . $script . '), style:not([nonce="fixture-style-nonce"])'))->toHaveCount(0);
    });

    it('writes no nonce without a CSP bundle', function (): void {
        expect($this->visit('/panel-routing')->filter('[nonce]'))->toHaveCount(0);

        $this::bootKernel(['environment' => 'registered_colors']);

        $page = $this->visit('/panel-routing');

        expect($page->filter('head style'))->toHaveCount(2)
            ->and($page->filter('[nonce]'))->toHaveCount(0);
    });

    it("prints the panel's head in order: favicon, panel marker, sheets, palette, font HTML, root style, then the entries", function (): void {
        $labels = $this->visit('/panel-appearance')->filter('head > link, head > meta[name="sylament-panel"], head > style, head > script[type="importmap"]')->each(
            fn(Crawler $element): string => match (true) {
                $element->nodeName() === 'meta' => 'marker',
                $element->nodeName() === 'script' => 'importmap',
                $element->nodeName() === 'style' => str_contains($element->text(), '@layer theme') ? 'root' : 'palette',
                $element->attr('rel') === 'icon' => 'favicon',
                $element->attr('rel') === 'modulepreload' => 'modulepreload',
                $element->attr('rel') === 'preconnect' => 'preconnect',
                str_contains((string) $element->attr('href'), 'panel-theme') => 'theme',
                str_contains((string) $element->attr('href'), 'support/styles/fonts') => 'fonts',
                default => 'font',
            },
        );

        expect(array_values(array_unique($labels)))->toBe(['favicon', 'marker', 'theme', 'fonts', 'palette', 'preconnect', 'font', 'root', 'importmap', 'modulepreload'])
            ->and(array_count_values($labels)['font'])->toBe(3);
    });

    it("prints Sylament's sheet, the fonts sheet, the app-wide sheets, the panel's sheets, then the palette, each sheet tracked for Turbo, identically on every page of the panel", function (): void {
        $this::bootKernel(['environment' => 'registered_stylesheets']);

        $tracked = fn(string $uri): array => $this->visit($uri)->filter('head [data-turbo-track]')->each(fn(Crawler $element): string => $element->outerHtml());
        $head = $this->visit('/panel-stylesheets')->filter('head > link[rel="stylesheet"], head > style');
        $labels = $head->each(fn(Crawler $element): string => match (true) {
            $element->nodeName() === 'style' => str_contains($element->text(), '@layer theme') ? 'root' : 'palette',
            str_contains((string) $element->attr('href'), 'support/styles/index') => 'sylament',
            str_contains((string) $element->attr('href'), 'support/styles/fonts') => 'fonts',
            str_contains((string) $element->attr('href'), 'app-wide-zeta') => 'app-wide zeta',
            str_contains((string) $element->attr('href'), 'app-wide-alpha') => 'app-wide alpha',
            str_contains((string) $element->attr('href'), 'styles/stylesheets/') => 'panel',
            default => 'other',
        });

        expect($labels)->toBe(['sylament', 'fonts', 'app-wide zeta', 'app-wide alpha', 'panel', 'panel', 'panel', 'palette', 'root'])
            ->and($head->filter('link')->each(fn(Crawler $link): ?string => $link->attr('data-turbo-track')))->toBe(array_fill(0, 7, 'reload'))
            ->and($tracked('/panel-stylesheets/notes-page'))->toBe($tracked('/panel-stylesheets'));
    });

    it("nonces the panel's two styles under a CSP bundle and none of its sheets", function (): void {
        $this::bootKernel(['environment' => 'csp']);

        $head = $this->visit('/panel-stylesheets')->filter('head');

        expect($head->filter('link[rel="stylesheet"]'))->toHaveCount(5)
            ->and($head->filter('link[nonce]'))->toHaveCount(0)
            ->and($head->filter('style[nonce="fixture-style-nonce"]'))->toHaveCount(2);
    });

    it("tracks the panel's sheets, styles and marker for Turbo, identically on every page of the panel and apart from another panel's", function (): void {
        $tracked = fn(string $uri): array => $this->visit($uri)->filter('head [data-turbo-track]')->each(
            fn(Crawler $element): array => [$element->attr('data-turbo-track'), $element->outerHtml()],
        );

        $dashboard = $tracked('/panel-appearance');
        $notes = $tracked('/panel-appearance/notes-page');
        $compact = $tracked('/panel-compact');

        expect(array_map(fn(array $element): string => preg_replace('/\s.*/s', '', $element[1]) ?? '', $dashboard))->toBe(['<meta', '<link', '<link', '<style', '<style'])
            ->and(array_unique(array_column([...$dashboard, ...$compact], 0)))->toBe(['reload'])
            ->and($notes)->toBe($dashboard)
            ->and($this->visit('/panel-appearance/notes-page')->filter('head meta[name="sylament-panel"]')->attr('content'))->toBe('panel-appearance')
            ->and($this->visit('/panel-compact')->filter('head meta[name="sylament-panel"]')->attr('content'))->toBe('panel-compact');
    });

    it("layers the panel's root variables under Sylament's theme layer and leaves the palette unlayered", function (): void {
        $styles = $this->visit('/panel-appearance')->filter('head style')->each(fn(Crawler $style): string => mb_trim($style->text()));

        expect($styles)->toHaveCount(2)
            ->and($styles[0])->toStartWith(':root {')
            ->and($styles[1])->toStartWith('@layer theme {');
    });

    it("carries the document's class, which the panel's font hangs on, and the panel's id as body classes", function (): void {
        expect(explode(' ', (string) $this->visit('/panel-appearance')->filter('body')->attr('class')))->toContain('sy', 'sy-pa-document', 'sy-panel-panel-appearance');
    });

    it("renders an application's override of the head and the body around the shipped regions", function (): void {
        $this::bootKernel(['environment' => 'template_overrides']);

        $page = $this->visit('/panel-routing/settings');

        expect($page->filter('head meta[name="fixture-override"]'))->toHaveCount(1)
            ->and($page->filter(Selectors::DOCUMENT_TITLE)->text())->toBe('Slugged Settings Page')
            ->and($page->filter('body > p.fixture-override, body ' . Selectors::NAVIGATION)->each(fn(Crawler $element): string => $element->nodeName()))->toBe(['p', 'nav'])
            ->and($page->filter('body ' . Selectors::PAGE))->toHaveCount(1);
    });

    it("shows a toast flashed by an earlier request in the document's outlet beside the shell, once", function (): void {
        $client = $this::getContainer()->get('test.client');

        $this->createLiveComponent(NotifyingHost::class, client: $client)->call('saveAndLeave');

        expect($this->visit('/admin/articles', client: $client))->toContainElement('body > ' . NotificationsSelectors::STACK . ' ' . NotificationsSelectors::TITLE, 'Saved')
            ->and($this->visit('/admin/articles', client: $client)->filter(NotificationsSelectors::TOAST)->count())->toBe(0);
    });

    it("writes the request's locale on the document's root as a language tag, and its direction", function (string $locale, string $lang, string $dir): void {
        $root = $this->visit('/panel-routing?locale=' . $locale)->filter('html');

        expect([$root->attr('lang'), $root->attr('dir')])->toBe([$lang, $dir]);
    })->with([
        'the default' => ['en', 'en', 'ltr'],
        'a language' => ['sk', 'sk', 'ltr'],
        'a language and a region' => ['pt_BR', 'pt-BR', 'ltr'],
        'a right-to-left language' => ['ar', 'ar', 'rtl'],
    ]);

    it("writes the locale Accept-Language negotiates on the document's root", function (string $header, string $lang, string $dir): void {
        $this::bootKernel(['environment' => 'accept_language']);
        $client = $this::getContainer()->get('test.client');
        $client->setServerParameter('HTTP_ACCEPT_LANGUAGE', $header);

        $root = $this->visit('/panel-routing', client: $client)->filter('html');

        expect([$root->attr('lang'), $root->attr('dir')])->toBe([$lang, $dir]);
    })->with([
        'a regional tag of an enabled locale' => ['pt-BR,pt;q=0.9', 'pt-BR', 'ltr'],
        'a right-to-left region falling back to its language' => ['ar-EG,ar;q=0.9', 'ar', 'rtl'],
    ]);

    it("writes the locale switcher's language on the document's root, the one its texts are translated in, where the request keeps its own", function (): void {
        $page = $this->visit('/panel-routing?switch_locale=sk');

        expect($page->filter('html')->attr('lang'))->toBe('sk')
            ->and($page->filter(Selectors::PAGE_HEADING)->text())->toBe('Nástenka');
    });

    it("prints the spa controller last on the body with the panel's mode and exceptions, which a page's own body attributes cannot undo, and the switch off in a panel that never calls spa()", function (): void {
        $values = fn(Crawler $body): array => [
            $body->attr('data-sylament--panels--spa-enabled-value'),
            $body->attr('data-sylament--panels--spa-url-exceptions-value'),
        ];
        $tokens = fn(Crawler $body): array => explode(' ', (string) $body->attr('data-controller'));

        $on = $this->visit('/spa/spa-body-page')->filter('body');
        $plain = $this->visit('/spa/notes-page')->filter('body');
        $off = $this->visit('/panel-routing')->filter('body');

        expect($tokens($on))->toBe(['fixture-body', 'sylament--panels--spa'])
            ->and($on->attr('data-screen'))->toBe('spa-body')
            ->and($values($on))->toBe(['true', '["\/spa\/exempt*","*\/spa\/other"]'])
            ->and($values($plain))->toBe(['true', '["\/spa\/exempt*","*\/spa\/other"]'])
            ->and($tokens($off))->toBe(['sylament--panels--spa'])
            ->and($values($off))->toBe(['false', '[]']);
    });

    it('stops Turbo prefetching on hover unless the panel is spa() and asks for it', function (): void {
        $meta = fn(string $uri): ?string => $this->visit($uri)->filter('head meta[name="turbo-prefetch"]')->extract(['content'])[0] ?? null;

        expect([$meta('/panel-routing'), $meta('/spa/notes-page'), $meta('/spa-prefetching')])->toBe(['false', 'false', null]);
    });

    it("prints the style nonce on a meta Turbo's progress bar reads, as an attribute, under a CSP bundle on every panel", function (): void {
        expect($this->visit('/spa/notes-page')->filter('head meta[name="csp-nonce"]'))->toHaveCount(0);

        $this::bootKernel(['environment' => 'csp']);

        $nonce = fn(string $uri): ?string => $this->visit($uri)->filter('head meta[name="csp-nonce"]')->attr('nonce');

        expect([$nonce('/spa/notes-page'), $nonce('/panel-routing')])->toBe(['fixture-style-nonce', 'fixture-style-nonce'])
            ->and($this->visit('/panel-routing')->filter('head meta[name="csp-nonce"][content]'))->toHaveCount(0);
    });
});

describe('boot', function (): void {
    it('boots the current panel before the page is built', function (): void {
        expect($this->visit('/panel-booting/booted-text-page'))->toContainElement(SchemasSelectors::TEXT, 'Booted in panel-booting');
    });

    it('boots the panel once per request', function (): void {
        $controller = $this::getContainer()->get(PageController::class);
        $requests = $this::getContainer()->get('request_stack');
        $hookLog = $this::getContainer()->get(HookLog::class);
        $attributes = ['_sylament_panel' => 'panel-booting', '_sylament_page' => BootedTextPage::class];

        $this::getContainer()->get('router')->getContext()->setParameter(PanelRouteLoader::LIVE_PREFIX, 'panel-booting/booted-text-page/_live');
        $requests->push($request = new Request(attributes: $attributes));
        $request->setSession(new Session(new MockArraySessionStorage()));
        $controller($request);
        $controller($request);
        $once = $hookLog->hooks;
        $requests->pop();
        $requests->push($next = new Request(attributes: $attributes));

        $next->setSession(new Session(new MockArraySessionStorage()));
        $controller($next);

        expect($once)->toBe(['boot'])
            ->and($hookLog->hooks)->toBe(['boot', 'boot']);
    });

    it("keeps one panel's boot registrations out of the next request on one kernel", function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        expect($this->visit('/panel-booting/booted-text-page', client: $client))->toContainElement(SchemasSelectors::TEXT, 'Booted in panel-booting')
            ->and($this->visit('/panel-unbooted/booted-text-page', client: $client))->toContainElement(SchemasSelectors::TEXT, 'Not booted')
            ->and($this->visit('/panel-booting/booted-text-page', client: $client))->toContainElement(SchemasSelectors::TEXT, 'Booted in panel-booting');
    });
});

describe('props', function (): void {
    it("hands the page its route's own parameters, never the loader's defaults", function (): void {
        $this->seed($article = new Article('Draft'));

        $page = $this->visit("/admin/articles/{$article->id}/edit");

        expect($this->renderedLiveProps($page))->toHaveKey('record', (string) $article->id)
            ->and($page->filter(Selectors::PAGE)->attr('_sylament_page'))->toBeNull()
            ->and($page->filter(Selectors::PAGE)->attr('_sylament_panel'))->toBeNull();
    });
});

describe('refusals', function (): void {
    it('answers an HTTP exception the page throws at mount as itself, and any other as its template error, untouched', function (): void {
        expect(fn(): mixed => $this->visit('/admin/articles/999999/edit'))->toThrow(NotFoundHttpException::class)
            ->and(fn(): mixed => $this->visit('/panel-branded/faulty'))->toThrow(RuntimeError::class, 'The page could not load its figures.');
    });

    it('refuses a page that names a width of no shipped type', function (): void {
        expect(fn() => $this->visit('/panel-routing/mistyped-width'))->toThrow(LogicException::class, sprintf('The page %s names a int under `maxContentWidth` in its layout data;', MistypedWidthPage::class));
    });

    it('refuses a request whose route names no panel, or a page that is no Page, naming the default to add', function (array $attributes, string $message): void {
        $request = new Request(attributes: $attributes);
        $this::getContainer()->get('request_stack')->push($request);

        expect(fn() => $this::getContainer()->get(PageController::class)($request))->toThrow(LogicException::class, $message);
    })->with([
        'no panel' => [['_sylament_page' => NotesPage::class], 'Panel page routes must carry a `_sylament_panel` default that resolves to a registered panel.'],
        'no page' => [['_sylament_panel' => 'panel-routing', '_sylament_page' => Article::class], 'Panel page routes must carry a `_sylament_page` default naming a Page subclass.'],
    ]);

    it('refuses a page that is no registered service, naming the registration to add', function (): void {
        $unregistered = new class extends Page {};
        $request = new Request(attributes: ['_sylament_panel' => 'panel-routing', '_sylament_page' => $unregistered::class]);
        $this::getContainer()->get('request_stack')->push($request);

        expect(fn() => $this::getContainer()->get(PageController::class)($request))
            ->toThrow(LogicException::class, sprintf('The page %s is not a registered service — register it in the application (or bundle) service configuration', $unregistered::class));
    });
});

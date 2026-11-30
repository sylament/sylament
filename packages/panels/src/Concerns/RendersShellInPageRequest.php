<?php

declare(strict_types=1);

namespace Sylament\Panels\Concerns;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Text;
use LogicException;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\ComponentRendererInterface;
use Symfony\UX\TwigComponent\ComponentTemplateFinderInterface;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Markup;

use function Symfony\Component\String\u;

/**
 * @internal the live shell's machinery: it renders an anonymous shell component as the live root, inside the request of
 *     the page that rendered it, and refuses an override that would leave the root unrefreshable
 */
trait RendersShellInPageRequest
{
    /**
     * The URI of the page the component was rendered on, re-matched around every refresh.
     *
     * @internal
     */
    #[LiveProp]
    public ?string $pageUri = null;

    private ?RequestStack $shellRequests = null;

    private ?RequestMatcherInterface $shellRouter = null;

    private ?ComponentRendererInterface $shellRenderer = null;

    private ?ComponentTemplateFinderInterface $shellTemplateFinder = null;

    private ?Environment $shellTwig = null;

    private ?PanelRegistry $shellPanels = null;

    /**
     * @internal
     */
    #[Required]
    public function setShellServices(
        RequestStack $requests,
        #[Autowire(service: 'router')]
        RequestMatcherInterface $router,
        ComponentRendererInterface $renderer,
        #[Autowire(service: 'ux.twig_component.component_template_finder')]
        ComponentTemplateFinderInterface $templateFinder,
        Environment $twig,
        PanelRegistry $panels,
    ): void {
        $this->shellRequests = $requests;
        $this->shellRouter = $router;
        $this->shellRenderer = $renderer;
        $this->shellTemplateFinder = $templateFinder;
        $this->shellTwig = $twig;
        $this->shellPanels = $panels;
    }

    /**
     * Names the panel the shell belongs to and the page it was rendered on, both the request's whatever the mount data
     * named; never the default panel, because the shell of a panel rendered outside its own routes is static.
     *
     * @internal
     */
    protected function mountShell(): Panel
    {
        $this->panelId = $this->getBelongingPanel()->get()?->getId() ?? throw new LogicException(sprintf('[%s] renders the live shell of the panel serving the request, and this request is served by none: render it from a panel page, or render the static shell component.', static::class));
        $this->pageUri = $this->getShellRequests()->getCurrentRequest()?->getRequestUri();

        return $this->getShellPanel();
    }

    /**
     * @internal
     */
    protected function getShellPanel(): Panel
    {
        $panelId = $this->panelId ?? throw new LogicException(sprintf('[%s] was mounted without a panel.', static::class));

        return ($this->shellPanels ?? throw $this->unwiredShell())->get($panelId)
            ?? throw new LogicException(sprintf('[%s] belongs to the panel "%s", which is not registered.', static::class, $panelId));
    }

    /**
     * The brand and theme switcher props `Layout` hands the static topbar and sidebar, and the URL the logo links to,
     * evaluated on every render.
     *
     * @return array{brandName: string|Markup|null, brandLogo: string|Markup|null, darkModeBrandLogo: string|Markup|null, brandLogoHeight: ?string, homeUrl: string, hasThemeSwitcher: bool, defaultThemeMode: string}
     *
     * @internal
     */
    protected function getShellChromeProps(Panel $panel): array
    {
        return [
            'brandName' => $panel->getBrandName(),
            'brandLogo' => $panel->getBrandLogo(),
            'darkModeBrandLogo' => $panel->getDarkModeBrandLogo(),
            'brandLogoHeight' => $panel->getBrandLogoHeight(),
            'homeUrl' => $panel->getHomeUrl() ?? $panel->getUrl(),
            'hasThemeSwitcher' => $panel->hasDarkMode() && ! $panel->isDarkModeForced() && $panel->hasThemeSwitcher(),
            'defaultThemeMode' => $panel->getDefaultThemeMode()->value,
        ];
    }

    /**
     * Renders the anonymous component with the live root's attributes on its root, in the page's request on a refresh.
     *
     * @param array<string, mixed> $props
     *
     * @internal
     */
    protected function renderShellComponent(string $name, ComponentAttributes $attributes, array $props): Markup
    {
        $requests = $this->getShellRequests();
        $live = $requests->getCurrentRequest();
        $main = $requests->getMainRequest();
        $page = $live instanceof Request && $main instanceof Request && $live->attributes->has('_live_component') && $this->pageUri !== null
            ? $this->makePageRequest($live, $this->pageUri)
            : null;
        $stamped = [];

        if ($main instanceof Request && $page instanceof Request) {
            foreach (['_route', '_route_params'] as $key) {
                $stamped[$key] = $main->attributes->has($key) ? [$main->attributes->get($key)] : [];
                $main->attributes->set($key, $page->attributes->get($key));
            }

            $requests->push($page);
        }

        try {
            $html = ($this->shellRenderer ?? throw $this->unwiredShell())->createAndRender($name, [...$attributes->all(), ...$props]);
        } finally {
            if ($main instanceof Request && $stamped !== []) {
                $requests->pop();

                foreach ($stamped as $key => $value) {
                    if ($value === []) {
                        $main->attributes->remove($key);
                    } else {
                        $main->attributes->set($key, $value[0]);
                    }
                }
            }
        }

        $this->assertShellRoot($html, $name, $attributes);

        return new Markup($html, 'UTF-8');
    }

    /**
     * The page's request as its GET matched it, so active-state closures reading the current request answer for the page;
     * a query string the client rewrote after the page loaded is not seen.
     */
    private function makePageRequest(Request $live, string $pageUri): Request
    {
        $queryString = (string) parse_url($pageUri, PHP_URL_QUERY);
        parse_str($queryString, $query);

        $server = [...$live->server->all(), 'REQUEST_URI' => $pageUri, 'QUERY_STRING' => $queryString, 'REQUEST_METHOD' => 'GET'];
        unset($server['CONTENT_TYPE'], $server['CONTENT_LENGTH'], $server['HTTP_CONTENT_TYPE'], $server['HTTP_CONTENT_LENGTH'], $server['PATH_INFO']);

        $page = $live->duplicate(query: $query, request: [], attributes: [], files: [], server: $server);
        $matched = ($this->shellRouter ?? throw $this->unwiredShell())->matchRequest($page);
        $parameters = $matched;
        unset($parameters['_route'], $parameters['_controller']);

        $page->attributes->add([...$matched, '_route_params' => $parameters]);

        return $page;
    }

    /**
     * UX replaces the live root with the first element of a refresh's output and throws in the browser when that element
     * is not the root, so an output of anything but one root element carrying the live attributes never refreshes.
     */
    private function assertShellRoot(string $html, string $name, ComponentAttributes $attributes): void
    {
        $liveName = $attributes->all()['data-live-name-value'] ?? null;
        $container = HTMLDocument::createEmpty()->createElement('div');
        $container->innerHTML = $html;

        $roots = [];

        foreach ($container->childNodes as $node) {
            if ($node instanceof Element) {
                $roots[] = sprintf('<%s>', $node->localName);
            } elseif ($node instanceof Text && mb_trim($node->data) !== '') {
                $roots[] = sprintf('text "%s"', u(mb_trim($node->data))->truncate(30, '…'));
            }
        }

        $root = $container->firstElementChild;

        if ($roots === [] || ! $root instanceof Element) {
            $problem = 'it renders no root element';
        } elseif (count($roots) > 1) {
            $problem = sprintf('it renders %d root nodes (%s)', count($roots), implode(', ', $roots));
        } elseif (! in_array('live', preg_split('/\s+/', (string) $root->getAttribute('data-controller'), flags: PREG_SPLIT_NO_EMPTY) ?: [], true)
            || $root->getAttribute('data-live-name-value') !== $liveName) {
            $problem = sprintf("its root <%s> does not print the component's attributes", $root->localName);
        } else {
            return;
        }

        $twig = $this->shellTwig ?? throw $this->unwiredShell();
        $template = ($this->shellTemplateFinder ?? throw $this->unwiredShell())->findAnonymousComponentTemplate($name)
            ?? throw new LogicException(sprintf('The "%s" component has no template.', $name));
        $source = $twig->getLoader()->getSourceContext($template);

        throw new RuntimeError(sprintf(
            'The "%1$s" component cannot be refreshed by "%2$s": %3$s. Render one root element that prints {{ attributes }}, and nothing but whitespace or comments around it ("%4$s").',
            $name,
            is_string($liveName) ? $liveName : '?',
            $problem,
            $source->getPath() !== '' ? $source->getPath() : $template,
        ), 1, $source);
    }

    private function getShellRequests(): RequestStack
    {
        return $this->shellRequests ?? throw $this->unwiredShell();
    }

    private function unwiredShell(): LogicException
    {
        return new LogicException(sprintf('[%s] was built without the container, so it cannot render the shell: register the class as a service and let the container build it.', static::class));
    }
}

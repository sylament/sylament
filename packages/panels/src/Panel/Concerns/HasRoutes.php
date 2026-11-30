<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use LogicException;
use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Page;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Service\Attribute\Required;

use function Sylament\Support\filled;

trait HasRoutes
{
    /**
     * @var array<Closure>
     */
    protected array $routes = [];

    protected string|Closure|null $homeUrl = null;

    /**
     * @var array<string>
     */
    protected array $domains = [];

    protected ?string $routeRegistrationDomain = null;

    protected string $path = '';

    private ?UrlGeneratorInterface $routeUrlGenerator = null;

    /**
     * @internal
     */
    #[Required]
    public function setRouteUrlGenerator(UrlGeneratorInterface $urlGenerator): void
    {
        $this->routeUrlGenerator = $urlGenerator;
    }

    public function path(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    public function domain(?string $domain): static
    {
        $this->domains(filled($domain) ? [$domain] : []);

        return $this;
    }

    /**
     * @param array<string> $domains
     */
    public function domains(array $domains): static
    {
        foreach ($domains as $domain) {
            if (filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
                throw new LogicException(sprintf(
                    'The domain "%s"%s is no literal host: give the host alone, without a scheme, a port, a path or a placeholder. For a domain that differs per environment, inject the value into the panel provider\'s constructor (#[Autowire(param: \'…\')] or #[Autowire(env: \'…\')]) and pass it to domains(); the routes keep the value they were built with until the router cache is rebuilt.',
                    $domain,
                    isset($this->id) ? sprintf(' of panel "%s"', $this->id) : '',
                ));
            }
        }

        $this->domains = $domains;

        return $this;
    }

    public function homeUrl(string|Closure|null $url): static
    {
        $this->homeUrl = $url;

        return $this;
    }

    public function routes(?Closure $routes): static
    {
        if ($routes instanceof Closure) {
            $this->routes[] = $routes;
        }

        return $this;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function route(string $name, array $parameters = [], bool $absolute = true): string
    {
        return $this->getRouteUrlGenerator()->generate(
            $this->generateRouteName($name),
            $parameters,
            $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::ABSOLUTE_PATH,
        );
    }

    /**
     * @internal Temporarily sets the domain while the route loader builds the panel's routes. Not a panel configuration hook.
     */
    public function registerRoutesForDomain(?string $domain, Closure $routes): void
    {
        $originalDomain = $this->routeRegistrationDomain;
        $this->routeRegistrationDomain = $domain;

        try {
            $routes();
        } finally {
            $this->routeRegistrationDomain = $originalDomain;
        }
    }

    public function generateRouteName(string $name): string
    {
        $domain = '';

        if (count($this->domains) > 1) {
            $domain = ($this->routeRegistrationDomain ?? $this->getCurrentDomain()) . '.';
        }

        return "sylament.{$this->getId()}.{$domain}{$name}";
    }

    /**
     * @return array<Closure>
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function getHomeUrl(): ?string
    {
        return $this->evaluate($this->homeUrl);
    }

    /**
     * @return array<string>
     */
    public function getDomains(): array
    {
        return $this->domains;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getUrl(): string
    {
        $rootPage = $this->getRootPage();

        if ($rootPage === null) {
            return $this->route('home');
        }

        return $this->getRouteUrlGenerator()->generate($rootPage::getRouteName($this), referenceType: UrlGeneratorInterface::ABSOLUTE_URL);
    }

    public function getRedirectUrl(): ?string
    {
        $firstGroup = array_first($this->getNavigation());

        if (! $firstGroup instanceof NavigationGroup) {
            return $this->getUrl();
        }

        $firstItem = array_first($firstGroup->getItems());

        if (! $firstItem instanceof NavigationItem) {
            return $this->getUrl();
        }

        return $firstItem->getUrl();
    }

    /**
     * The first page mounted at the panel's root, which takes the home route's place there.
     *
     * @internal
     *
     * @return class-string<Page>|null
     */
    public function getRootPage(): ?string
    {
        return array_find($this->getPages(), static fn (string $page): bool => mb_trim($page::getRoutePath(), '/') === '');
    }

    /**
     * The request context's host when it is one of the panel's domains, spelled as the panel declares it, else the first domain.
     */
    private function getCurrentDomain(): string
    {
        $host = $this->getRouteUrlGenerator()->getContext()->getHost();

        return array_find($this->domains, static fn (string $domain): bool => mb_strtolower($domain) === $host)
            ?? array_first($this->domains)
            ?? throw new LogicException(sprintf('Panel "%s" has no domain to name its routes after.', $this->getId()));
    }

    private function getRouteUrlGenerator(): UrlGeneratorInterface
    {
        return $this->routeUrlGenerator ?? throw new LogicException(sprintf('Panel "%s" was built without the container, so it has no router to generate its URLs with: build panels through a PanelProvider.', $this->getId()));
    }
}

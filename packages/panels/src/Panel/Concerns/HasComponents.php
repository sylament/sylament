<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use LogicException;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Symfony\Contracts\Service\Attribute\Required;

trait HasComponents
{
    /**
     * @var array<class-string<Page>>
     */
    protected array $pages = [];

    /**
     * @var array<string>
     */
    protected array $pageDirectories = [];

    /**
     * @var array<string>
     */
    protected array $pageNamespaces = [];

    /**
     * @var array<class-string<Resource>>
     */
    protected array $resources = [];

    /**
     * @var array<string>
     */
    protected array $resourceDirectories = [];

    /**
     * @var array<string>
     */
    protected array $resourceNamespaces = [];

    private ?DiscoverableComponents $discoverableComponents = null;

    /**
     * @internal
     */
    #[Required]
    public function setDiscoverableComponents(DiscoverableComponents $discoverableComponents): void
    {
        $this->discoverableComponents = $discoverableComponents;
    }

    /**
     * @param array<class-string<Page>> $pages
     */
    public function pages(array $pages): static
    {
        $this->pages = [...$this->pages, ...$pages];

        return $this;
    }

    /**
     * @param array<class-string<Resource>> $resources
     */
    public function resources(array $resources): static
    {
        $this->resources = [...$this->resources, ...$resources];

        return $this;
    }

    public function discoverPages(string $in, string $for): static
    {
        $namespace = $this->normaliseDiscoveryNamespace($in, $for);

        if ($namespace === null) {
            return $this;
        }

        $pages = $this->getDiscoverableComponents()->getPages($namespace);

        $this->pageDirectories[] = $in;
        $this->pageNamespaces[] = $namespace;

        return $this->pages($pages);
    }

    public function discoverResources(string $in, string $for): static
    {
        $namespace = $this->normaliseDiscoveryNamespace($in, $for);

        if ($namespace === null) {
            return $this;
        }

        $resources = $this->getDiscoverableComponents()->getResources($namespace);

        $this->resourceDirectories[] = $in;
        $this->resourceNamespaces[] = $namespace;

        return $this->resources($resources);
    }

    /**
     * @return array<class-string<Page>>
     */
    public function getPages(): array
    {
        return array_values(array_unique($this->pages));
    }

    /**
     * @return array<string>
     */
    public function getPageDirectories(): array
    {
        return $this->pageDirectories;
    }

    /**
     * @return array<string>
     */
    public function getPageNamespaces(): array
    {
        return $this->pageNamespaces;
    }

    /**
     * @return array<class-string<Resource>>
     */
    public function getResources(): array
    {
        return array_values(array_unique($this->resources));
    }

    /**
     * @return array<string>
     */
    public function getResourceDirectories(): array
    {
        return $this->resourceDirectories;
    }

    /**
     * @return array<string>
     */
    public function getResourceNamespaces(): array
    {
        return $this->resourceNamespaces;
    }

    /**
     * @return string|null the namespace without its outer backslashes, null when the call discovers nothing
     */
    private function normaliseDiscoveryNamespace(string $in, string $for): ?string
    {
        if (mb_trim($in) === '' || mb_trim($for) === '') {
            return null;
        }

        if (str_contains($for, '*')) {
            throw new LogicException(sprintf('Panel discovery has no wildcard namespaces: "%s" was given, so name the namespace itself, such as "App\Sylament\Resources".', $for));
        }

        $namespace = mb_trim(mb_trim($for), '\\');

        return $namespace === '' ? null : $namespace;
    }

    private function getDiscoverableComponents(): DiscoverableComponents
    {
        return $this->discoverableComponents ?? throw new LogicException('This panel was built outside the container, so it cannot discover resources or pages: build it with Panel::make() after the kernel boots.');
    }
}

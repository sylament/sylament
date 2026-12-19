<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection;

use LogicException;
use Psr\Container\ContainerInterface;
use Sylament\Panels\Pages\Page;

/**
 * Hands an unmounted page whose gate navigation and the band ask, from the class-keyed locator the page pass builds.
 *
 * @internal
 */
class PageResolver
{
    public function __construct(
        private readonly ContainerInterface $pages,
    ) {}

    /**
     * A fresh instance per call, its services set and its live props unset; a decorator stands in for the class it
     * decorates.
     *
     * @param class-string<Page> $pageClass
     */
    public function get(string $pageClass): Page
    {
        if (! $this->pages->has($pageClass)) {
            throw new LogicException(sprintf(
                'The page class "%1$s" is not a registered service, so its gate cannot be asked on an instance. Register it, for example with $services->load(\'App\\\\Sylament\\\\Pages\\\\\', \'../src/Sylament/Pages/\')->autowire()->autoconfigure() in config/services.php.',
                $pageClass,
            ));
        }

        $page = $this->pages->get($pageClass);

        if (! $page instanceof Page) {
            throw new LogicException(sprintf('The page locator returned a non-page service for %s.', $pageClass));
        }

        return $page;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Website\Panel;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\CacheWarmer\WarmableInterface;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;

/**
 * Generates as a path every URL the docs kernels are asked for with a host (an absolute URL or a network path), such
 * as a resource's `getUrl()` in a frame's links and a live response: the compile renders on `localhost` and the
 * server answers behind the Worker, so no host either kernel knows is the origin the browser loaded the frame from,
 * while every route of theirs is answered by that origin.
 *
 * @internal
 */
#[AsDecorator('router')]
final readonly class OriginRelativeRouter implements RequestMatcherInterface, RouterInterface, WarmableInterface
{
    public function __construct(
        #[AutowireDecorated]
        private RouterInterface&RequestMatcherInterface&WarmableInterface $router,
    ) {}

    /**
     * @param array<array-key, mixed> $parameters
     */
    public function generate(string $name, array $parameters = [], int $referenceType = self::ABSOLUTE_PATH): string
    {
        return $this->router->generate(
            $name,
            $parameters,
            in_array($referenceType, [self::ABSOLUTE_URL, self::NETWORK_PATH], true) ? self::ABSOLUTE_PATH : $referenceType,
        );
    }

    public function setContext(RequestContext $context): void
    {
        $this->router->setContext($context);
    }

    public function getContext(): RequestContext
    {
        return $this->router->getContext();
    }

    public function getRouteCollection(): RouteCollection
    {
        return $this->router->getRouteCollection();
    }

    /**
     * @return array<mixed>
     */
    public function match(string $pathinfo): array
    {
        return $this->router->match($pathinfo);
    }

    /**
     * @return array<mixed>
     */
    public function matchRequest(Request $request): array
    {
        return $this->router->matchRequest($request);
    }

    /**
     * @return string[]
     */
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        return $this->router->warmUp($cacheDir, $buildDir);
    }
}

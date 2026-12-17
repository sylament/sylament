<?php

declare(strict_types=1);

namespace Sylament\Actions\Testing;

use LogicException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Routing\RequestContextAwareInterface;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents as BaseInteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;
use Symfony\UX\LiveComponent\Test\Util\AssertDispatchedEvent;
use Symfony\UX\LiveComponent\Test\Util\AssertEmittedEvent;

/**
 * For a `KernelTestCase`, as UX's trait is.
 *
 * @template TTestable of Testable = Testable
 */
trait InteractsWithLiveComponents
{
    use BaseInteractsWithLiveComponents {
        createLiveComponent as createTestLiveComponent;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return TTestable
     */
    protected function createLiveComponent(string $name, array $data = [], ?KernelBrowser $client = null): Testable
    {
        $container = self::getContainer();
        $client ??= $container->get('test.client');

        if (!$client instanceof KernelBrowser) {
            throw new LogicException(sprintf('The [test.client] service is a [%s], not a [%s].', get_debug_type($client), KernelBrowser::class));
        }

        $router = $container->get('router');

        if (!$router instanceof RequestContextAwareInterface) {
            throw new LogicException(sprintf('The [router] service is a [%s], not a [%s].', get_debug_type($router), RequestContextAwareInterface::class));
        }

        $routerContext = $router->getContext();
        $parameters = $routerContext->getParameters();
        $data = $this->prepareLiveComponentMount($name, $data);
        $preparedParameters = [];

        foreach ($routerContext->getParameters() as $key => $value) {
            if (is_string($key) && (!array_key_exists($key, $parameters) || $parameters[$key] !== $value)) {
                $preparedParameters[$key] = $value;
            }
        }

        $routerContext->setParameters($parameters);

        return new ($this->getTestableClass())($this->createTestLiveComponent($name, $data, $client), $client, $routerContext, $preparedParameters);
    }

    /**
     * Runs the container's mount preparers, which a kernel outside test mode, or without the bundle, does not have.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function prepareLiveComponentMount(string $name, array $data): array
    {
        $container = self::getContainer();

        if (!$container->has(LiveComponentMountPreparers::class)) {
            return $data;
        }

        $preparers = $container->get(LiveComponentMountPreparers::class);

        if (!$preparers instanceof LiveComponentMountPreparers) {
            throw new LogicException(sprintf('The [%s] service is not the mount preparers.', LiveComponentMountPreparers::class));
        }

        return $preparers->prepare($name, $data);
    }

    /**
     * Takes the tester {@see createLiveComponent()} builds as well as UX's own, which
     * {@see createTestLiveComponent()} builds.
     */
    protected function assertComponentEmitEvent(Testable|TestLiveComponent $testLiveComponent, string $expectedEventName): AssertEmittedEvent
    {
        $event = $testLiveComponent->getEmittedEvent($testLiveComponent->render(), $expectedEventName);

        self::assertNotNull($event, sprintf('The component "%s" did not emit event "%s".', $testLiveComponent->getName(), $expectedEventName));

        return new AssertEmittedEvent($this, $event['event'], $event['data']);
    }

    protected function assertComponentNotEmitEvent(Testable|TestLiveComponent $testLiveComponent, string $eventName): void
    {
        self::assertNull($testLiveComponent->getEmittedEvent($testLiveComponent->render(), $eventName), sprintf('The component "%s" did emit event "%s".', $testLiveComponent->getName(), $eventName));
    }

    protected function assertComponentDispatchBrowserEvent(Testable|TestLiveComponent $testLiveComponent, string $expectedEventName): AssertDispatchedEvent
    {
        $event = $testLiveComponent->getDispatchedBrowserEvent($testLiveComponent->render(), $expectedEventName);

        self::assertNotNull($event, sprintf('The component "%s" did no dispatch browser event "%s".', $testLiveComponent->getName(), $expectedEventName));

        return $this->createAssertDispatchedEvent($event);
    }

    protected function assertComponentNotDispatchBrowserEvent(Testable|TestLiveComponent $testLiveComponent, string $eventName): void
    {
        self::assertNull($testLiveComponent->getDispatchedBrowserEvent($testLiveComponent->render(), $eventName), sprintf('The component "%s" did dispatch browser event "%s".', $testLiveComponent->getName(), $eventName));
    }

    /**
     * UX types a browser event as it types an emitted one, though it carries its `payload`
     * where an emitted one carries its `data`.
     *
     * @param array<string, mixed> $event
     */
    private function createAssertDispatchedEvent(array $event): AssertDispatchedEvent
    {
        /** @var string $name */
        $name = $event['event'];
        /** @var array<string, mixed> $payload */
        $payload = $event['payload'];

        return new AssertDispatchedEvent($this, $name, $payload);
    }

    /**
     * @return class-string<TTestable>
     */
    protected function getTestableClass(): string
    {
        return Testable::class;
    }
}

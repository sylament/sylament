<?php

declare(strict_types=1);

namespace Sylament\Actions\Testing;

use LogicException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents as BaseInteractsWithLiveComponents;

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
        $client ??= self::getContainer()->get('test.client');

        if (!$client instanceof KernelBrowser) {
            throw new LogicException(sprintf('The [test.client] service is a [%s], not a [%s].', get_debug_type($client), KernelBrowser::class));
        }

        return new ($this->getTestableClass())($this->createTestLiveComponent($name, $data, $client), $client);
    }

    /**
     * @return class-string<TTestable>
     */
    protected function getTestableClass(): string
    {
        return Testable::class;
    }
}

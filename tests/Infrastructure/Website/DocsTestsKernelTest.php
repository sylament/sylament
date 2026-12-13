<?php

declare(strict_types=1);

use App\Twig\Components\PostPublisher;
use PHPUnit\Framework\Attributes\RequiresEnvironmentVariable;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Tests\Infrastructure\Website\DocsTestsKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;

/**
 * Runs through `composer docs:test`, as the tests of the testing pages do: it pins the rulings of the
 * kernel those tests run on, which no root-suite test can reach, since the root suite binds the fixture kernel.
 */
#[RequiresEnvironmentVariable('KERNEL_CLASS', DocsTestsKernel::class)]
final class DocsTestsKernelTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testRebootsTheKernelBeforeEachRequestAfterTheFirst(): void
    {
        $tester = $this->createLiveComponent(PostPublisher::class, ['postId' => 6]);
        $tester->render();

        $first = self::getContainer();

        $tester->refresh();
        $second = self::getContainer();

        $tester->refresh();
        $third = self::getContainer();

        $this->assertNotSame($first, $second);
        $this->assertNotSame($second, $third);
    }

    public function testServesTheLiveRouteWithTheLocalePlaceholder(): void
    {
        $router = self::getContainer()->get('router');
        $this->assertInstanceOf(RouterInterface::class, $router);

        $this->assertSame(
            '/{_locale}/_components/{_live_component}/{_live_action}',
            $router->getRouteCollection()->get('ux_live_component')?->getPath(),
        );
    }
}

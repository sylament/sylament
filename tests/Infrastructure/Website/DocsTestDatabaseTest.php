<?php

declare(strict_types=1);

use App\Entity\Post;
use App\Twig\Components\PostPublisher;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\RequiresEnvironmentVariable;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Tests\Infrastructure\Website\DocsTestsKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Runs through `composer docs:test`, as the tests of the testing pages do: it pins the database
 * those tests share across the kernel's reboots, which no root-suite test can reach, since the root suite binds the fixture kernel.
 */
#[RequiresEnvironmentVariable('KERNEL_CLASS', DocsTestsKernel::class)]
final class DocsTestDatabaseTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testStartsEachTestOnTheBlogFixtures(): void
    {
        $this->createLiveComponent(PostPublisher::class, ['postId' => 6])->render();

        $this->assertSame('draft', $this->statusOfPostSix());
    }

    public function testKeepsAWriteForTheKernelsThatBootAfterIt(): void
    {
        $tester = $this->createLiveComponent(PostPublisher::class, ['postId' => 6])->callAction('publish');
        $writer = self::getContainer();

        $tester->refresh();

        $this->assertNotSame($writer, self::getContainer());
        $this->assertSame('published', $this->statusOfPostSix());
    }

    private function statusOfPostSix(): ?string
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager->find(Post::class, 6)?->getStatus();
    }
}

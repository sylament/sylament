<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostPublisher;
use PHPUnit\Framework\Assert;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Actions\Testing\Testable;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class BlogTestable extends Testable
{
    public function assertTitleShown(string $title): static
    {
        Assert::assertStringContainsString($title, $this->render()->toString());

        return $this;
    }
}

abstract class BlogTestCase extends KernelTestCase
{
    /** @use InteractsWithLiveComponents<BlogTestable> */
    use InteractsWithLiveComponents;

    /**
     * @return class-string<BlogTestable>
     */
    protected function getTestableClass(): string
    {
        return BlogTestable::class;
    }
}

final class PostPublisherTitleTest extends BlogTestCase
{
    public function testShowsThePostTitle(): void
    {
        $this->createLiveComponent(PostPublisher::class, ['postId' => 6])
            ->assertTitleShown('Writing reusable Twig components');
    }
}

return PostPublisherTitleTest::class;

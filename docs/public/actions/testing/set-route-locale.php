<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostLanguage;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostLanguageRouteLocaleTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testPrintsTheLocaleOfTheRoute(): void
    {
        $crawler = $this->createLiveComponent(PostLanguage::class)
            ->setRouteLocale('fr')
            ->render()
            ->crawler();

        $this->assertSame('fr', $crawler->filter('[data-locale]')->text());
    }
}

return PostLanguageRouteLocaleTest::class;

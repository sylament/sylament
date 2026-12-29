<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Pages;

use App\Entity\User;
use App\Sylament\Pages\Moderation;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class ModerationAccessTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testOpensForAnEditor(): void
    {
        $page = $this->createLiveComponent(Moderation::class)
            ->actingAs($this->userWithRole('ROLE_EDITOR'))
            ->refresh();

        $this->assertStringContainsString(
            'Comments that wait for a review',
            (string) $page->render(),
        );
    }

    public function testRefusesAUserWithoutTheRole(): void
    {
        $page = $this->createLiveComponent(Moderation::class)
            ->actingAs($this->userWithRole('ROLE_AUTHOR'));

        $this->expectException(AccessDeniedHttpException::class);

        $page->render();
    }

    private function userWithRole(string $role): User
    {
        $user = new User();
        $user->setName('Ada Lovelace');
        $user->setEmail('ada@example.com');
        $user->setRoles(['ROLE_ADMIN', $role]);

        $entityManager = self::getContainer()
            ->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}

return ModerationAccessTest::class;

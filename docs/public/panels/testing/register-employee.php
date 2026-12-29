<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Pages;

use App\Entity\User;
use App\Sylament\Pages\RegisterEmployee;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class RegisterEmployeeStoredTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testStoresTheNewUser(): void
    {
        $requestStack = self::getContainer()->get('request_stack');
        $this->assertInstanceOf(RequestStack::class, $requestStack);

        $requestStack->push(Request::create('/admin/register'));
        $page = $this->createLiveComponent(RegisterEmployee::class);
        $page->render();
        $requestStack->pop();

        $page
            ->set('data', [
                'name' => 'Ada Lovelace',
                'jobTitle' => 'Editor',
                'email' => 'ada@example.com',
                'password' => 'correct horse',
                'passwordConfirmation' => 'correct horse',
            ])
            ->call('register')
            ->assertRedirect('/admin');

        $entityManager = self::getContainer()
            ->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $user = $entityManager->getRepository(User::class)
            ->findOneBy(['email' => 'ada@example.com']);

        $this->assertSame('Editor', $user?->getJobTitle());
        $this->assertNotSame('correct horse', $user->getPassword());
    }
}

return RegisterEmployeeStoredTest::class;

<?php

declare(strict_types=1);

namespace App\Controller;

use Sylament\Notifications\Notification;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

final class PublishPostController extends AbstractController
{
    #[Route('/posts/publish', name: 'post_publish', methods: ['POST'])]
    public function __invoke(): RedirectResponse
    {
        Notification::make()
            ->title('Post published')
            ->send();

        return $this->redirectToRoute('post_index');
    }
}

return PublishPostController::class;

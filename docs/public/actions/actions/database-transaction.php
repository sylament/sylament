<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Tag;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Notifications\Notification;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
class TagCreator implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function addTagAction(): Action
    {
        return Action::make('addTag')
            ->databaseTransaction()
            ->action(function (Action $action): void {
                $tag = new Tag();
                $tag->setName('release');

                $this->entityManager->persist($tag);
                $this->entityManager->flush();

                $tags = $this->entityManager->getRepository(Tag::class);

                if ($tags->count([]) > 5) {
                    Notification::make()
                        ->title('The blog keeps at most five tags')
                        ->warning()
                        ->send();

                    $action->cancel(shouldRollBackDatabaseTransaction: true);
                }
            });
    }
}

return TagCreator::class;

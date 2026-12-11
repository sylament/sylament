<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Author;
use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Actions\CreateAction;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\State\Relationship;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
class AuthorPostCreator implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    #[LiveProp]
    public int $authorId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function schemas(): array
    {
        return [];
    }

    public function createAction(): CreateAction
    {
        return CreateAction::make()
            ->recordClass(Post::class)
            ->relationship(fn(): Relationship => new Relationship(
                owner: $this->getAuthor(),
                name: 'posts',
            ))
            ->schema([
                TextInput::make('title'),
                DateTimePicker::make('publishedAt'),
            ]);
    }

    private function getAuthor(): Author
    {
        return $this->entityManager->find(Author::class, $this->authorId)
            ?? throw new NotFoundHttpException();
    }
}

return AuthorPostCreator::class;

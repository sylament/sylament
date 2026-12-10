<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class PostSeoForm implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    #[LiveProp]
    public int $postId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function mount(int $postId): void
    {
        $this->postId = $postId;

        $this->getSchema('form')->fill($this->getPost());
    }

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->record($this->getPost())
            ->statePath('data')
            ->components([
                Group::make()
                    ->relationship('seo')
                    ->components([
                        TextInput::make('title'),
                        Textarea::make('description'),
                    ]),
            ]);
    }

    #[LiveAction]
    public function save(): void
    {
        $schema = $this->getSchema('form');

        $schema->getData();

        $this->entityManager->flush();
        $schema->loadStateFromRelationships();
    }

    private function getPost(): Post
    {
        return $this->entityManager->find(Post::class, $this->postId)
            ?? throw new NotFoundHttpException();
    }
}

return PostSeoForm::class;

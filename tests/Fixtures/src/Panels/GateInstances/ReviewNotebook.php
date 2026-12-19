<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Entity\Article;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A third record page of a notebook, whose band parameters name the article titled "Sealed" in place of its own record.
 */
#[AsLiveComponent]
final class ReviewNotebook extends EditRecord
{
    protected static string $resource = NotebookResource::class;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function getSubNavigationParameters(): array
    {
        $sealed = $this->entityManager->getRepository(Article::class)->findOneBy(['title' => 'Sealed']);

        return ['record' => (string) $sealed?->id];
    }
}

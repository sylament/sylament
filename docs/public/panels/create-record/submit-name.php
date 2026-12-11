<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Psr\Log\LoggerInterface;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;

#[AsLiveComponent]
final class CreateHandledPost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    public function getSubmitFormLiveComponentMethodName(): string
    {
        return 'createAndLog';
    }

    #[LiveAction]
    public function createAndLog(): ?RedirectResponse
    {
        $this->logger->info('A post is being created.');

        return $this->create();
    }
}

return CreateHandledPost::class;

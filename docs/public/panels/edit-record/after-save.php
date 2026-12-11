<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Psr\Log\LoggerInterface;
use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EditLoggedPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    protected function afterSave(): void
    {
        $this->logger->info('Post saved.', [
            'post' => $this->record,
        ]);
    }
}

return EditLoggedPost::class;

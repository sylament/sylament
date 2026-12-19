<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\Concerns\InteractsWithRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class AuditedPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function getPages(): array
    {
        return [
            'index' => ListAuditedPosts::route('/'),
            'audit' => PostAudit::route('/{record}/audit'),
        ];
    }
}

#[AsLiveComponent]
final class ListAuditedPosts extends ListRecords
{
    protected static string $resource = AuditedPostResource::class;
}

#[AsLiveComponent]
final class PostAudit extends Page
{
    use InteractsWithRecord;

    protected static string $resource = AuditedPostResource::class;

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorization,
    ) {}

    /**
     * @param array<string, string> $parentRecords
     */
    public function mount(int|string $record, array $parentRecords = []): void
    {
        $this->mountRecord($record, $parentRecords);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters)
            && $this->authorization->isGranted('ROLE_AUDITOR');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Text::make('Audit trail'),
            ]);
    }
}

return AuditedPostResource::class;

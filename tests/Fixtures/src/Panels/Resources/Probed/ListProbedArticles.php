<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Probed;

use Sylament\Actions\CreateAction;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Tests\Fixtures\Panels\Resources\ModalArticleResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A list page whose own `form()` and `infolist()` feed only its modals, with a create header action.
 */
#[AsLiveComponent]
class ListProbedArticles extends ListRecords
{
    use ProbesNamedSchemas;

    protected static string $resource = ModalArticleResource::class;

    public function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

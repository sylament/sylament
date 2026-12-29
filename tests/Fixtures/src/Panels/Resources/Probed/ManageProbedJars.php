<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Probed;

use Sylament\Actions\CreateAction;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tests\Fixtures\Panels\Resources\StockedLarderResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A related-records page whose own `form()` and `infolist()` feed only its modals, with a create header action.
 */
#[AsLiveComponent]
final class ManageProbedJars extends ManageRelatedRecords
{
    use ProbesNamedSchemas;

    protected static string $resource = StockedLarderResource::class;

    protected static string $relationship = 'jars';

    public function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

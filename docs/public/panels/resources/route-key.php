<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Tags;

use App\Entity\Tag;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class RouteKeyTagResource extends Resource
{
    protected static ?string $recordClass = Tag::class;

    protected static ?string $recordRouteKeyName = 'name';

    public function getPages(): array
    {
        return [
            'index' => ListRouteKeyTags::route('/'),
            'edit' => EditRouteKeyTag::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListRouteKeyTags extends ListRecords
{
    protected static string $resource = RouteKeyTagResource::class;
}

#[AsLiveComponent]
final class EditRouteKeyTag extends EditRecord
{
    protected static string $resource = RouteKeyTagResource::class;
}

return RouteKeyTagResource::class;

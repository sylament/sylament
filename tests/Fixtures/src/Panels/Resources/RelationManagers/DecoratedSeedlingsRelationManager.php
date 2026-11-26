<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\RelationManagers;

use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The garden's seedlings under a table heading; the `decorated_components` environment decorates {@see SeedlingsRelationManager} with it.
 */
#[AsLiveComponent]
final class DecoratedSeedlingsRelationManager extends SeedlingsRelationManager
{
    public function table(Table $table): Table
    {
        return parent::table($table)->heading('Decorated seedlings');
    }
}

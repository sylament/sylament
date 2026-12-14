<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\CurrentPanel;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Filters\Filter;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * An application's own live component, with no `BelongsToPanel`, whose filterable table reads the current
 * panel's id while `table()` builds it, into the `HookLog` and into its heading.
 */
#[AsLiveComponent(name: 'Panels:PanelTrackingFilterableTable', template: '@Fixtures/tables/table.html.twig')]
class PanelTrackingFilterableTable implements InteractsWithSchemas, InteractsWithTable
{
    use DefaultActionTrait;
    use HasSchemas;
    use HasTable;

    public function __construct(
        private readonly CurrentPanel $currentPanel,
        private readonly HookLog $hookLog,
    ) {}

    /**
     * @return array<string>
     */
    public function schemas(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        $panelId = $this->currentPanel->get()?->getId() ?? 'no panel';
        $this->hookLog->record('table built in ' . $panelId);

        return $table
            ->heading('Built in ' . $panelId)
            ->records(static fn(): array => [
                ['__key' => 'lamp', 'name' => 'Lamp'],
            ])
            ->columns([
                TextColumn::make('name'),
            ])
            ->filters([
                Filter::make('short'),
            ]);
    }
}

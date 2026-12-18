<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A table of larder jars whose three columns are hidden for the jar labelled "Plum" alone, and shown with no record
 * bound, as the table's header asks them: the editable label, sortable and searchable globally and on its own input,
 * the opener whose click runs a closure, and the position, whose click mounts the `restack` action. The label's write,
 * the opener's closure and the action each record the jar they were handed in the `HookLog`.
 */
#[AsLiveComponent(name: 'Tables:RecordHiddenColumnLarderJarTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class RecordHiddenColumnLarderJarTable implements InteractsWithActions, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HookLog $hookLog,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar'))
            ->columns([
                TextInputColumn::make('label')
                    ->sortable()
                    ->searchable(isIndividual: true)
                    ->hidden(static fn(?LarderJar $record): bool => $record?->label === 'Plum')
                    ->updateStateUsing(function (LarderJar $record): void {
                        $this->hookLog->record("relabel {$record->label}");
                    }),
                TextColumn::make('opener')
                    ->state('Open')
                    ->hidden(static fn(?LarderJar $record): bool => $record?->label === 'Plum')
                    ->action(function (LarderJar $record): void {
                        $this->hookLog->record("open {$record->label}");
                    }),
                TextColumn::make('position')
                    ->hidden(static fn(?LarderJar $record): bool => $record?->label === 'Plum')
                    ->action(Action::make('restack')->action(function (LarderJar $record): void {
                        $this->hookLog->record("restack {$record->label}");
                    })),
            ]);
    }
}

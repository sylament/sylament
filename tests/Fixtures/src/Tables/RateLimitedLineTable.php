<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\InvoiceLine;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A table of the composite-keyed lines its `lineClass` names, `OrderLine` or `InvoiceLine`, whose `export` row action
 * runs once a minute per line and records the note of the line it ran on in the request's {@see HookLog}; its `review`
 * row action opens a modal whose nested `confirm` runs once a minute and records the note of the line it inherited.
 */
#[AsLiveComponent(name: 'Tables:RateLimitedLineTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class RateLimitedLineTable implements InteractsWithActions, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasTable;

    /**
     * @var class-string<InvoiceLine|OrderLine>
     */
    #[LiveProp]
    public string $lineClass = OrderLine::class;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HookLog $hookLog,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('line')->from($this->lineClass, 'line'))
            ->columns([
                TextColumn::make('note'),
            ])
            ->recordActions([
                Action::make('export')
                    ->rateLimit(1)
                    ->action(function (InvoiceLine|OrderLine $record): void {
                        $this->hookLog->record("export: {$record->note}");
                    }),
                Action::make('review')
                    ->modalHeading('Review line')
                    ->registerModalActions([
                        Action::make('confirm')
                            ->rateLimit(1)
                            ->action(function (InvoiceLine|OrderLine $record): void {
                                $this->hookLog->record("confirm: {$record->note}");
                            }),
                    ]),
            ]);
    }
}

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
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\InvoiceLine;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A table of the records its `lineClass` names: the composite-keyed `OrderLine` or `InvoiceLine`, or an `Article`,
 * keyed by one generated id. Each action records, in the request's {@see HookLog}, its name and the label of the record
 * it ran on (a line's note, an article's title). Its column's `flag` action and its `export` row action run once a
 * minute per record; its `review` row action opens a modal whose nested `confirm` runs once a minute on the record it
 * inherited, whose nested `recheck` runs once a minute on the record its `line` argument names among the table's rows,
 * and whose nested `inspect` opens a modal over the record its `line` argument names, where `countersign` runs once a
 * minute on the record it inherited. Its `audit` header action runs once a minute on the record its `line` argument
 * names, and its `feature` header action runs on the first line its repository finds, which it holds when drawn.
 */
#[AsLiveComponent(name: 'Tables:RateLimitedLineTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class RateLimitedLineTable implements InteractsWithActions, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasTable;

    /**
     * @var class-string<Article|InvoiceLine|OrderLine>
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
                TextColumn::make(($this->lineClass === Article::class) ? 'title' : 'note')
                    ->action(
                        Action::make('flag')
                            ->rateLimit(1)
                            ->action(function (Article|InvoiceLine|OrderLine $record): void {
                                $this->recordRun('flag', $record);
                            }),
                    ),
            ])
            ->headerActions([
                Action::make('audit')
                    ->rateLimit(1)
                    ->record(fn(array $arguments): Article|InvoiceLine|OrderLine|null => $this->getLineNamedBy($arguments))
                    ->action(function (Article|InvoiceLine|OrderLine $record): void {
                        $this->recordRun('audit', $record);
                    }),
                Action::make('feature')
                    ->record(fn(): Article|InvoiceLine|OrderLine|null => $this->entityManager->getRepository($this->lineClass)->findOneBy([]))
                    ->action(function (Article|InvoiceLine|OrderLine $record): void {
                        $this->recordRun('feature', $record);
                    }),
            ])
            ->recordActions([
                Action::make('export')
                    ->rateLimit(1)
                    ->action(function (Article|InvoiceLine|OrderLine $record): void {
                        $this->recordRun('export', $record);
                    }),
                Action::make('review')
                    ->modalHeading('Review line')
                    ->registerModalActions([
                        Action::make('confirm')
                            ->rateLimit(1)
                            ->action(function (Article|InvoiceLine|OrderLine $record): void {
                                $this->recordRun('confirm', $record);
                            }),
                        Action::make('recheck')
                            ->rateLimit(1)
                            ->record(fn(array $arguments): Article|InvoiceLine|OrderLine|null => $this->getLineNamedBy($arguments))
                            ->action(function (Article|InvoiceLine|OrderLine $record): void {
                                $this->recordRun('recheck', $record);
                            }),
                        Action::make('inspect')
                            ->modalHeading('Inspect line')
                            ->record(fn(array $arguments): Article|InvoiceLine|OrderLine|null => $this->getLineNamedBy($arguments))
                            ->registerModalActions([
                                Action::make('countersign')
                                    ->rateLimit(1)
                                    ->action(function (Article|InvoiceLine|OrderLine $record): void {
                                        $this->recordRun('countersign', $record);
                                    }),
                            ]),
                    ]),
            ]);
    }

    /**
     * @param array<mixed> $arguments
     */
    private function getLineNamedBy(array $arguments): Article|InvoiceLine|OrderLine|null
    {
        $key = $arguments['line'] ?? null;
        $record = is_string($key) ? $this->getTableRecord($key) : null;

        return ($record instanceof Article || $record instanceof InvoiceLine || $record instanceof OrderLine) ? $record : null;
    }

    private function recordRun(string $action, Article|InvoiceLine|OrderLine $record): void
    {
        $this->hookLog->record(sprintf('%s: %s', $action, ($record instanceof Article) ? $record->title : $record->note));
    }
}

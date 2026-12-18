<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\BulkBody;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\BulkAction;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Support\Twig\Template;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Product;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Twig\Markup;

use function Sylament\Support\template;

/**
 * A product table whose bulk actions only report failures, each with the message or body its
 * name says, so the failure notification's body can be read off the notification.
 */
#[AsLiveComponent(name: 'Actions:BodyReportingProductTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class BodyReportingProductTable implements InteractsWithActions, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('product')->from(Product::class, 'product'))
            ->columns([
                TextColumn::make('name'),
            ])
            ->defaultSort('name')
            ->toolbarActions([
                $this->reporting('keyed', static function (BulkAction $action): void {
                    $message = static fn(int $count, int $total, bool $isAll): string => "{$count} of {$total} are out of stock" . ($isAll ? ' (all)' : '');

                    $action->reportBulkProcessingFailure('stock', $message);
                    $action->reportBulkProcessingFailure('stock', $message);
                    $action->reportBulkProcessingFailure('locked', 'One is locked');
                }),
                $this->reporting('unkeyed', static function (BulkAction $action): void {
                    $action->reportBulkProcessingFailure();
                    $action->reportBulkProcessingFailure();
                })->missingBulkProcessingFailureNotificationMessage(static fn(int $count, int $total): string => "{$count} of {$total} <failed> & no stated reason"),
                $this->reporting('folded', static function (BulkAction $action): void {
                    $action->reportBulkProcessingSuccessfulRecordsCount(1);
                })->missingBulkProcessingFailureNotificationMessage(static fn(int $count, int $total): string => "{$count} of {$total} left out"),
                $this->reporting('completeUnkeyed', static function (BulkAction $action): void {
                    $action->reportCompleteBulkProcessingFailure();
                })->missingBulkProcessingFailureNotificationMessage(static fn(int $count, int $total): string => "{$count} of {$total} all failed"),
                $this->reporting('completeKeyed', static function (BulkAction $action): void {
                    $action->reportCompleteBulkProcessingFailure('closed', static fn(int $count, bool $isAll): string => "{$count} closed" . ($isAll ? ', all of them' : ''));
                }),
                $this->reporting('silent', static function (BulkAction $action): void {
                    $action->reportBulkProcessingFailure();
                }),
                $this->reporting('escaped', static function (BulkAction $action): void {
                    $action->reportBulkProcessingFailure('text', '<b>bold</b> & "quoted"');
                    $action->reportBulkProcessingFailure('template', static fn(): Template => template('@Fixtures/forms/templated-help.html.twig', ['record' => ['name' => 'Lamp']]));
                }),
                $this->reporting('custom', static function (BulkAction $action): void {
                    $action->reportBulkProcessingFailure('stock', 'Out of stock');
                    $action->reportBulkProcessingFailure();
                })->failureNotificationBody(static fn(int $failureCount, array $failureMessages): string => "{$failureCount} failed, " . count($failureMessages) . ' with a message & a reason'),
                $this->reporting('customMarkup', static function (BulkAction $action): void {
                    $action->reportBulkProcessingFailure();
                })->failureNotificationBody(template('@Fixtures/forms/templated-help.html.twig', ['record' => ['name' => 'Rug']])),
                DenyingBulkAction::make('injected')
                    ->action(static function (DenyingBulkAction $action): void {
                        $action->denyRecords(['No delete'], 1);
                        $action->reportBulkProcessingFailure('stock', static fn(int $count): string => "{$count} out of stock");
                        $action->reportBulkProcessingFailure();
                    })
                    ->failureNotificationTitle(static fn(array $authorizationFailureMessages, int $missingAuthorizationFailureMessageCount, array $processingFailureMessages, array $failureMessages, int $missingProcessingFailureMessageCount): string => sprintf(
                        'auth [%s] + %d, processing [%s] + %d, all [%s]',
                        self::join($authorizationFailureMessages),
                        $missingAuthorizationFailureMessageCount,
                        self::join($processingFailureMessages),
                        $missingProcessingFailureMessageCount,
                        self::join($failureMessages),
                    )),
                DenyingBulkAction::make('denied')
                    ->action(static function (DenyingBulkAction $action): void {
                        $action->denyRecords(['You may <b>not</b> delete 1 & more.'], 1);
                    })
                    ->failureNotificationTitle('Not all done')
                    ->missingBulkAuthorizationFailureNotificationMessage(static fn(int $count, int $total): string => "You may <i>not</i> touch {$count} of {$total} & co.")
                    ->missingBulkProcessingFailureNotificationMessage('Never shown'),
            ]);
    }

    /**
     * @param array<mixed> $messages
     */
    private static function join(array $messages): string
    {
        return implode('|', array_map(static fn(mixed $message): string => $message instanceof Markup || is_string($message) ? (string) $message : '', $messages));
    }

    private function reporting(string $name, Closure $report): BulkAction
    {
        return BulkAction::make($name)
            ->action($report)
            ->failureNotificationTitle('Not all done');
    }
}

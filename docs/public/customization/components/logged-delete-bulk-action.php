<?php

declare(strict_types=1);

namespace App\Action;

use Psr\Log\LoggerInterface;
use Sylament\Actions\DeleteBulkAction;

final class LoggedDeleteBulkAction extends DeleteBulkAction
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    protected function setUp(): void
    {
        parent::setUp();

        $this->fetchSelectedRecords(false);
    }

    /**
     * @param list<string> $keys
     */
    protected function deleteSelectedRecordsByKey(array $keys): int
    {
        $deleted = parent::deleteSelectedRecordsByKey($keys);

        $this->logger->info('Records deleted', [
            'keys' => $keys,
            'deleted' => $deleted,
        ]);

        return $deleted;
    }
}

return LoggedDeleteBulkAction::class;

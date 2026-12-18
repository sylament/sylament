<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\BulkBody;

use Sylament\Actions\BulkAction;
use Twig\Markup;

/**
 * A bulk action that fills the authorization buckets the way per-record authorization does
 * once it lands, so the failure body's authorization half can be driven without it.
 */
class DenyingBulkAction extends BulkAction
{
    /**
     * @param list<string|Markup> $messages
     */
    public function denyRecords(array $messages, int $withoutMessage): void
    {
        $total = $this->getTotalSelectedRecordsCount();

        $this->bulkAuthorizationFailureMessages = $messages;
        $this->bulkAuthorizationFailureWithoutMessageCount = $withoutMessage;
        $this->successfulSelectedRecordsCount = max(0, $total - count($messages) - $withoutMessage);
    }
}

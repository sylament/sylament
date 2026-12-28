<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Members;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Halts the write of an account named {@see self::HALTING_NAME}, once the form is mapped onto it.
 */
#[AsLiveComponent]
final class EditMember extends EditRecord
{
    public const string HALTING_NAME = 'Halted';

    protected static string $resource = MemberResource::class;

    protected function handleRecordUpdate(object $record): object
    {
        if ($record instanceof Account && $record->name === self::HALTING_NAME) {
            $this->halt();
        }

        return parent::handleRecordUpdate($record);
    }
}

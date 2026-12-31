<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Pages;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Panels\Resources\CabinetResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

use function Sylament\Support\blank;

/**
 * An edit page that shows the last two digits of the code alone and withholds the note, so its save leaves out either
 * one nobody typed.
 */
#[AsLiveComponent]
final class EditCabinet extends EditRecord
{
    protected static string $resource = CabinetResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $details = is_array($data['details'] ?? null) ? $data['details'] : [];

        if (is_string($details['code'] ?? null)) {
            $details['code'] = '**' . mb_substr($details['code'], -2);
        }

        unset($details['note']);

        return [...$data, 'details' => $details];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $details = is_array($data['details'] ?? null) ? $data['details'] : [];

        if (is_string($details['code'] ?? null) && str_starts_with($details['code'], '**')) {
            unset($details['code']);
        }

        if (blank($details['note'] ?? null)) {
            unset($details['note']);
        }

        return [...$data, 'details' => $details];
    }
}

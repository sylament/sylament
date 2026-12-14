<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Pages;

use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Tests\Fixtures\Panels\Resources\PottedPlantResource;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Answers the notification title as a message of the `fixtures-panels` domain naming the plant, and none when the
 * name is {@see self::SILENT_NAME}.
 */
#[AsLiveComponent]
final class CreateTitledPottedPlant extends CreateRecord
{
    public const string SILENT_NAME = 'Toast nothing';

    protected static string $resource = PottedPlantResource::class;

    protected function getCreatedNotificationTitle(): ?TranslatableInterface
    {
        $name = is_string($this->data['name'] ?? null) ? $this->data['name'] : '';

        return $name === self::SILENT_NAME ? null : new TranslatableMessage('notification.created', ['name' => $name], 'fixtures-panels');
    }
}

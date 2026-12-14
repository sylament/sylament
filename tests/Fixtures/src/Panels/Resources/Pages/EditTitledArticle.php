<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Pages;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Answers the notification title as a message of the `fixtures-panels` domain naming the article, and none when the
 * title is {@see self::SILENT_TITLE}.
 */
#[AsLiveComponent]
final class EditTitledArticle extends EditRecord
{
    public const string SILENT_TITLE = 'Toast nothing';

    protected static string $resource = ArticleResource::class;

    protected function getSavedNotificationTitle(): ?TranslatableInterface
    {
        $title = is_string($this->data['title'] ?? null) ? $this->data['title'] : '';

        return $title === self::SILENT_TITLE ? null : new TranslatableMessage('notification.saved', ['title' => $title], 'fixtures-panels');
    }
}

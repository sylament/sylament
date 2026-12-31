<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasIconItems;
use Sylament\Tables\Twig\TablesIconAlias;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;

class IconColumn extends Column
{
    use CanWrap;
    use HasIconItems;

    protected string $template = '@SylamentTables/partials/IconColumn/index.html.twig';

    private ?bool $cachedIsBooleanFromMetadata = null;

    protected function getDefaultBooleanIcon(bool $state): string
    {
        return $state ? TablesIconAlias::COLUMNS_ICON_COLUMN_TRUE : TablesIconAlias::COLUMNS_ICON_COLUMN_FALSE;
    }

    protected function getBooleanIconText(bool $state): TranslatableInterface
    {
        return $state ? new TranslatableMessage('table.columns.icon.boolean.true', domain: 'sylament-tables') : new TranslatableMessage('table.columns.icon.boolean.false', domain: 'sylament-tables');
    }

    /**
     * Unset, the answer comes from the record class's Doctrine mapping — false on
     * the records lane, where there is no mapping to ask.
     */
    protected function isBooleanState(): bool
    {
        if ($this->cachedIsBooleanFromMetadata !== null) {
            return $this->cachedIsBooleanFromMetadata;
        }

        $table = $this->table;
        $entityManager = $table?->getQueryEntityManager();
        $recordClass = $table?->getRecordClass();

        if (!$entityManager instanceof EntityManagerInterface || $recordClass === null) {
            return $this->cachedIsBooleanFromMetadata = false;
        }

        return $this->cachedIsBooleanFromMetadata = $entityManager->getClassMetadata($recordClass)->getTypeOfField($this->getName()) === 'boolean';
    }
}

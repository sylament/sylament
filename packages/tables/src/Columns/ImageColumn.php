<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\State\StoredValues;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasImageItems;
use Sylament\Support\Enums\TextSize;

class ImageColumn extends Column
{
    use CanWrap;
    use HasImageItems;

    protected string $template = '@SylamentTables/partials/ImageColumn/index.html.twig';

    public function limitedRemainingText(bool|Closure $condition = true, TextSize|string|Closure|null $size = null): static
    {
        $this->hasLimitedRemainingText = $condition;
        $this->limitedRemainingTextSize($size);

        return $this;
    }

    protected function getDefaultImageHeight(bool $isStacked): string
    {
        return $isStacked ? '2rem' : '2.5rem';
    }

    /**
     * Security: a row's record is the server's until a form has written onto it, as a refused edit modal leaves it, and
     * from then on only what the database holds at the column's own path is sure to be.
     */
    protected function canResolveStoredFile(string $path): bool
    {
        $host = $this->table?->getLiveComponent();
        $record = $this->getRecord();

        if (! $host instanceof InteractsWithSchemas || ! $host->hasMappedRecord() || ! is_object($record)) {
            return true;
        }

        $manager = $this->getTable()->getQueryEntityManager();

        if (!$manager instanceof EntityManagerInterface) {
            return false;
        }

        $stored = new StoredValues($manager);

        if ($stored->isStored($record) && ! $stored->hasChanges()) {
            return true;
        }

        // A state() closure of its own may build the path from anything on the record.
        if ($this->getStateUsing !== null) {
            return false;
        }

        $separator = $this->getSeparator();

        return array_any(
            $stored->read($record, explode('.', $this->getName())),
            static fn(mixed $value): bool => is_string($value)
                && ($value === $path || ($separator !== null && $separator !== '' && in_array($path, explode($separator, $value), true))),
        );
    }
}

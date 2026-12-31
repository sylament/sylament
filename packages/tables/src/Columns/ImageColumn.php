<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns;

use Closure;
use LogicException;
use Sylament\Schemas\State\StoredValues;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasImageItems;
use Sylament\Support\Enums\TextSize;
use Symfony\Contracts\Service\Attribute\Required;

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
     * @internal the service `setStoredValues()` injects
     */
    protected ?StoredValues $storedValues = null;

    /**
     * @internal
     */
    #[Required]
    public function setStoredValues(StoredValues $storedValues): void
    {
        $this->storedValues = $storedValues;
    }

    /**
     * Security: a path gets a URL while no managed record holds something the database does not, a column over a mapped
     * place also for what the database stores there.
     */
    protected function canResolveStoredFile(string $path): bool
    {
        $storedValues = $this->storedValues;

        if (! $storedValues instanceof StoredValues) {
            // One built with `new` lacks its storage too, and that is the error to name first.
            $this->getFilesystemRegistry();

            throw new LogicException(sprintf('The [%s] column cannot ask what its record stores; register it as a service.', $this->getName()));
        }

        $record = $this->getRecord();
        $record = is_object($record) ? $record : null;
        $segments = explode('.', $this->getName());

        if ($record === null || $this->getStateUsing !== null || ! $storedValues->isMapped($record, $segments)) {
            return ! $storedValues->differ($record);
        }

        $separator = $this->getSeparator();

        // A getter may answer other than its column holds, which is the server's while nothing differs.
        return array_any(
            $this->readStoredValues(static fn(): array => $storedValues->read($record, $segments)),
            static fn(mixed $value): bool => is_string($value)
                && ($value === $path || ($separator !== null && $separator !== '' && in_array($path, explode($separator, $value), true))),
        ) || ! $storedValues->differ($record);
    }
}

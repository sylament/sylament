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

use function Sylament\Support\wrap;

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
     * Security: a column over a mapped place shows only what the database stores there. Any other path, a getter's, a
     * state() closure's or an array row's, gets no URL while a managed record holds something the database does not.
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
        $isStored = array_any(
            $this->readStoredValues(static fn(): array => $storedValues->read($record, $segments)),
            static fn(mixed $value): bool => is_string($value)
                && ($value === $path || ($separator !== null && $separator !== '' && in_array($path, explode($separator, $value), true))),
        );

        // A default() path stands in for what the record does not hold, as a state() closure's does.
        return $isStored || ($this->defaultState !== null
            && in_array($path, wrap($this->getDefaultState()), true)
            && ! $storedValues->differ($record));
    }
}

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
use Throwable;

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
     * Security: a path gets a URL while no managed record holds something the database does not. One over a mapped place
     * gets it for what the database stores there, and else only for what a getter makes of mapped values alone.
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

        if ($storedValues->isAmong($path, $this->readStoredValues('stored', static fn(): array => $storedValues->read($record, $segments)), $this->getSeparator())) {
            return true;
        }

        return ! $storedValues->differ($record) && $this->isAnsweredByMappedValues($storedValues, $record, $path);
    }

    /**
     * Whether a getter that answers other than its column holds, or default(), makes the path of mapped values alone.
     */
    private function isAnsweredByMappedValues(StoredValues $storedValues, object $record, string $path): bool
    {
        try {
            $stored = $storedValues->withoutUnmappedValues($record);

            if ($stored === $record) {
                return true;
            }

            $answers = $this->readStoredValues('answered', fn(): array => $this->getPropertyAccessor()->walkRecord($stored, $this->getName())->values);
        } catch (Throwable) {
            // A getter that needs what a listener of the load put there answers nothing without it.
            $answers = [];
        }

        $paths = array_map(static fn(mixed $answer): array => array_values(wrap($answer)), [...$answers, $this->getDefaultState()]);

        return $storedValues->isAmong($path, array_merge(...$paths), $this->getSeparator());
    }
}

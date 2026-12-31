<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use Closure;
use League\Flysystem\FilesystemException;
use League\Flysystem\WhitespacePathNormalizer;
use LogicException;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\HasKeyedItems;
use Sylament\Schemas\State\StoredValues;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasImageItems;
use Sylament\Support\Enums\TextSize;
use Symfony\Contracts\Service\Attribute\Required;

use function Sylament\Support\blank;
use function Sylament\Support\wrap;

/**
 * A stored file is shown only where the database stores its path: at this entry's own place on the record that owns the
 * state. Any other path is shown only when {@see preventFilePathTampering()} allows it.
 */
class ImageEntry extends Entry
{
    use CanWrap;
    use HasImageItems;

    protected string $template = '@SylamentInfolists/partials/ImageEntry/index.html.twig';

    /**
     * @internal the service `setStoredValues()` injects
     */
    protected ?StoredValues $storedValues = null;

    protected bool|Closure $shouldPreventFilePathTampering = true;

    protected ?Closure $allowFilePathUsing = null;

    public function limitedRemainingText(bool|Closure $condition = true, bool|Closure $isSeparate = false, TextSize|string|Closure|null $size = null): static
    {
        if ($isSeparate !== false) {
            throw new LogicException(sprintf('Entry [%s] passes isSeparate to limitedRemainingText(), which nothing draws; leave it false.', $this->getName()));
        }

        $this->hasLimitedRemainingText = $condition;
        $this->limitedRemainingTextSize($size);

        return $this;
    }

    public function canWrapByDefault(): bool
    {
        return true;
    }

    protected function getDefaultImageHeight(bool $isStacked): string
    {
        return $isStacked ? '2.5rem' : '8rem';
    }

    /**
     * @internal
     */
    #[Required]
    public function setStoredValues(StoredValues $storedValues): void
    {
        $this->storedValues = $storedValues;
    }

    /**
     * Shows a file path that the record does not store at this entry's own place: with `$allowFilePathUsing`, each path
     * it answers `true` for; with `false`, every path.
     */
    public function preventFilePathTampering(bool|Closure $condition = true, ?Closure $allowFilePathUsing = null): static
    {
        $this->shouldPreventFilePathTampering = $condition;
        $this->allowFilePathUsing = $allowFilePathUsing;

        return $this;
    }

    public function shouldPreventFilePathTampering(): bool
    {
        return (bool) $this->evaluate($this->shouldPreventFilePathTampering);
    }

    /**
     * Security: a path gets a URL only when the database stores it at this entry's place on the record, or the developer
     * allows it and no managed record holds something the database does not.
     */
    protected function canResolveStoredFile(string $path): bool
    {
        $storedValues = $this->storedValues;

        if (! $storedValues instanceof StoredValues) {
            // One built with `new` lacks its storage too, and that is the error to name first.
            $this->getFilesystemRegistry();

            throw new LogicException(sprintf('The [%s] entry cannot ask what its record stores; register it as a service.', $this->getName()));
        }

        [$record, $segments] = $this->findStatePathBelowRecord();
        $record = is_object($record) ? $record : null;

        if ($record !== null && $storedValues->isAmong($path, $this->readStoredValues('stored', static fn(): array => $storedValues->read($record, $segments)), $this->getSeparator())) {
            return true;
        }

        if (! $this->shouldPreventFilePathTampering()) {
            return ! $storedValues->differ($record);
        }

        if ($this->allowFilePathUsing instanceof Closure) {
            try {
                // Security: the path as the storage reads it, or a check for `shared/` would admit `shared/../secret.png`.
                $file = new WhitespacePathNormalizer()->normalizePath($path);
            } catch (FilesystemException) {
                // One that leaves the storage, or that no storage reads, names no file to ask about.
                return false;
            }

            return $this->evaluate($this->allowFilePathUsing, ['file' => $file]) && ! $storedValues->differ($record);
        }

        // A path somebody wrote where a save could store it, or into a state marked as the client's, is nothing to report.
        // Where the record holds just what the database does, a getter answers another path, which needs the allowance.
        if (! $this->isDefaultImage($path) && ($this->isConstantStateFromRawState()
            || ($record !== null && ! $this->hasConstantState && $storedValues->isMapped($record, $segments)
                && ($storedValues->read($record, $segments) === [] || $storedValues->holdsUnstoredValues($record))))) {
            return false;
        }

        if ($this->isDrawingItems && $this->hasReportedRefusal) {
            return false;
        }

        $this->hasReportedRefusal = true;

        // No value may break a page that works: a kernel in debug throws this, any other logs it.
        trigger_error(sprintf(
            "Entry [%1\$s] shows its default image for a path the record does not store there. Allow it with ImageEntry::make('%1\$s')->preventFilePathTampering(allowFilePathUsing: fn (string \$file): bool => …), answering true for the paths you vouch for, or allow every path with preventFilePathTampering(false).",
            $this->getName(),
        ), E_USER_WARNING);

        return false;
    }

    /**
     * Whether the path is what `default()` stands in with, the record holding nothing there.
     */
    private function isDefaultImage(string $path): bool
    {
        if (! $this->hasDefaultState || ! $this->storedValues?->isAmong($path, array_values(wrap($this->getDefaultState())), $this->getSeparator())) {
            return false;
        }

        $state = $this->getContainer()->getConstantState();
        $statePath = $this->getConstantStatePath();

        return blank($statePath === null ? $state : $this->getPropertyAccessor()->walkRecord($state, $statePath)->toState());
    }

    /**
     * The record that owns what this entry shows, and the entry's path below it: its container's constant state, or,
     * where that is what a form's or a repeatable entry's items hold, the record around them. Security: the key of an item
     * is null in it, because a client picks that key, so it must name no association and no key of a column.
     *
     * @return array{mixed, list<string|null>}
     */
    private function findStatePathBelowRecord(): array
    {
        $segments = $this->splitPath($this->getStatePath());

        for ($item = $this->getContainer(); ($parent = $item->getParentComponent()) instanceof Component; $item = $parent->getContainer()) {
            if (! $parent instanceof HasKeyedItems && ! $parent instanceof RepeatableEntry) {
                continue;
            }

            $position = count($this->splitPath($parent->getStatePath()));
            $keyLength = count($this->splitPath($item->getStatePath())) - $position;

            // Security: a key with a dot, which only a client writes, would name a place by the segments it adds.
            if ($keyLength > 1) {
                return [null, $segments];
            }

            // A slot beside the items, such as belowContent(), adds no key.
            if ($keyLength === 1) {
                array_splice($segments, $position, 1, [null]);
            }
        }

        $container = $this->getContainer();

        // An item of a repeatable entry that is no record holds a part of the one around it.
        $around = $container;

        while (! is_object($around->getConstantState()) && ($parent = $around->getParentComponent()) instanceof Component) {
            $around = $parent->getContainer();

            if ($parent instanceof RepeatableEntry) {
                $container = $around;
            }
        }

        if (! $container->isConstantStateFromRawState()) {
            return [$container->getConstantState(), array_slice($segments, count($this->splitPath($container->getConstantStatePath())))];
        }

        while (true) {
            $record = $container->getRecord(withParentComponentRecord: false);

            if (is_object($record)) {
                return [$record, array_slice($segments, count($this->splitPath($container->getStatePath())))];
            }

            $parent = $container->getParentComponent();

            if (!$parent instanceof Component) {
                return [null, $segments];
            }

            $record = $parent->getRecord(withContainerRecord: false);

            if (is_object($record)) {
                $recordPath = $parent->ownsRecordSubtree() ? $parent->getContainer()->getStatePath() : $parent->getStatePath();

                return [$record, array_slice($segments, count($this->splitPath($recordPath)))];
            }

            $container = $parent->getContainer();
        }
    }

    /**
     * @return list<string>
     */
    private function splitPath(?string $path): array
    {
        return blank($path) ? [] : explode('.', $path);
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use BackedEnum;
use Closure;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use LogicException;
use Sylament\Support\Enums\TextSize;
use Sylament\Support\Filesystem\FilesystemRegistry;
use Sylament\Support\Twig\ComponentAttributeBag;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;
use function Sylament\Support\sanitize_url;

trait HasImageItems
{
    use EvaluatesItemState;
    use HasStateItems;

    /**
     * @internal the service `setFilesystemRegistry()` injects
     */
    protected ?FilesystemRegistry $filesystemRegistry = null;

    /**
     * @internal
     */
    protected ?FilesystemOperator $cachedDisk = null;

    /**
     * @internal
     */
    protected ?string $cachedDiskName = null;

    /**
     * @internal machinery state: whether the path last asked for a URL was refused one
     */
    protected bool $isFilePathRefused = false;

    /**
     * What is read of the record once for all the items being drawn, by what it is: what it stores at this component's
     * path, and what a getter there makes of it.
     *
     * @internal machinery state
     *
     * @var array<string, list<mixed>>
     */
    protected array $drawnStoredValues = [];

    /**
     * @internal machinery state
     */
    protected bool $isDrawingItems = false;

    /**
     * @internal machinery state: whether these items have already reported a path they refused
     */
    protected bool $hasReportedRefusal = false;

    protected string|Closure|null $diskName = null;

    protected string|Closure|null $visibility = null;

    protected int|string|Closure|null $imageHeight = null;

    protected int|string|Closure|null $imageWidth = null;

    protected bool|Closure $isCircular = false;

    protected bool|Closure $isSquare = false;

    protected bool|Closure $isStacked = false;

    protected int|Closure|null $overlap = null;

    protected int|Closure|null $ring = null;

    protected int|Closure|null $limit = null;

    protected bool|Closure $hasLimitedRemainingText = false;

    protected TextSize|string|Closure|null $limitedRemainingTextSize = null;

    protected string|Markup|Template|TranslatableInterface|Closure|null $limitedRemainingTextTooltip = null;

    protected bool|Closure $shouldCheckFileExistence = true;

    protected string|TranslatableInterface|Closure|null $alt = null;

    protected string|Closure|null $defaultImageUrl = null;

    /**
     * @var array<array<mixed>|Closure>
     */
    protected array $extraImgAttributes = [];

    #[Required]
    public function setFilesystemRegistry(FilesystemRegistry $filesystemRegistry): void
    {
        $this->filesystemRegistry = $filesystemRegistry;
    }

    public function getFilesystemRegistry(): FilesystemRegistry
    {
        return $this->filesystemRegistry ?? throw new LogicException(sprintf(
            'The [%s] %s was built with `new` and cannot resolve a storage disk; register it as a service so the filesystem registry reaches it.',
            $this->getName(),
            $this->evaluationIdentifier,
        ));
    }

    public function disk(string|Closure|null $disk): static
    {
        $this->diskName = $disk;

        return $this;
    }

    public function getDiskName(mixed $state = null, ?object $relatedRecord = null): string
    {
        $name = $this->evaluate($this->diskName, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));

        if (filled($name)) {
            return $name;
        }

        return $this->getFilesystemRegistry()->getDefaultDiskName();
    }

    /**
     * Memoized per resolved name, not per instance: `disk()` may name a closure, so the same
     * component can answer for two storages over its lifetime.
     */
    public function getDisk(mixed $state = null, ?object $relatedRecord = null): FilesystemOperator
    {
        $name = func_num_args() > 0 ? $this->getDiskName($state, $relatedRecord) : $this->getDiskName();

        if ($this->cachedDisk instanceof FilesystemOperator && $this->cachedDiskName === $name) {
            return $this->cachedDisk;
        }

        $this->cachedDiskName = $name;

        return $this->cachedDisk = $this->getFilesystemRegistry()->get($name);
    }

    public function visibility(string|Closure|null $visibility): static
    {
        $this->visibility = $visibility;

        return $this;
    }

    /**
     * The explicitly configured visibility only — unset, each file's own visibility is read from
     * the storage when its URL is minted, not inferred from a disk name as Filament does.
     */
    public function getVisibility(mixed $state = null, ?object $relatedRecord = null): ?string
    {
        return $this->evaluate($this->visibility, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }

    public function imageHeight(int|string|Closure|null $height): static
    {
        $this->imageHeight = $height;

        return $this;
    }

    public function getImageHeight(): ?string
    {
        $height = $this->evaluate($this->imageHeight);

        if ($height === null) {
            return null;
        }

        if (is_int($height)) {
            return "{$height}px";
        }

        return $height;
    }

    public function imageWidth(int|string|Closure|null $width): static
    {
        $this->imageWidth = $width;

        return $this;
    }

    public function getImageWidth(): ?string
    {
        $width = $this->evaluate($this->imageWidth);

        if ($width === null) {
            return null;
        }

        if (is_int($width)) {
            return "{$width}px";
        }

        return $width;
    }

    public function imageSize(int|string|Closure $size): static
    {
        $this->imageWidth($size);
        $this->imageHeight($size);

        return $this;
    }

    public function circular(bool|Closure $condition = true): static
    {
        $this->isCircular = $condition;

        return $this;
    }

    public function isCircular(): bool
    {
        return (bool) $this->evaluate($this->isCircular);
    }

    public function square(bool|Closure $condition = true): static
    {
        $this->isSquare = $condition;

        return $this;
    }

    public function isSquare(): bool
    {
        return (bool) $this->evaluate($this->isSquare);
    }

    public function stacked(bool|Closure $condition = true): static
    {
        $this->isStacked = $condition;

        return $this;
    }

    public function isStacked(): bool
    {
        return (bool) $this->evaluate($this->isStacked);
    }

    public function overlap(int|Closure|null $overlap): static
    {
        $this->overlap = $overlap;

        return $this;
    }

    public function getOverlap(): ?int
    {
        return $this->evaluate($this->overlap);
    }

    public function ring(int|Closure|null $ring): static
    {
        $this->ring = $ring;

        return $this;
    }

    public function getRing(): ?int
    {
        return $this->evaluate($this->ring);
    }

    public function limit(int|Closure|null $limit = 3): static
    {
        $this->limit = $limit;

        return $this;
    }

    public function getLimit(): ?int
    {
        return $this->evaluate($this->limit);
    }

    public function hasLimitedRemainingText(): bool
    {
        return (bool) $this->evaluate($this->hasLimitedRemainingText);
    }

    public function limitedRemainingTextSize(TextSize|string|Closure|null $size): static
    {
        $this->limitedRemainingTextSize = $size;

        return $this;
    }

    public function getLimitedRemainingTextSize(): TextSize|string|null
    {
        $size = $this->evaluate($this->limitedRemainingTextSize);

        if (blank($size)) {
            return null;
        }

        if (is_string($size)) {
            return TextSize::tryFrom($size) ?? $size;
        }

        return $size;
    }

    /**
     * The class fragment templates emit for the remaining text's size: `sy-size-<value>` for a
     * `TextSize` case, a custom string as-is, null when unset — so templates never type-sniff
     * the enum-vs-string union.
     */
    public function getLimitedRemainingTextSizeClass(): ?string
    {
        $size = $this->getLimitedRemainingTextSize();

        if ($size === null) {
            return null;
        }

        if ($size instanceof BackedEnum) {
            return 'sy-size-' . $size->value;
        }

        return $size;
    }

    public function limitedRemainingTextTooltip(string|Markup|Template|TranslatableInterface|Closure|null $tooltip): static
    {
        $this->limitedRemainingTextTooltip = $tooltip;

        return $this;
    }

    public function getLimitedRemainingTextTooltip(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->limitedRemainingTextTooltip)));
    }

    public function checkFileExistence(bool|Closure $condition = true): static
    {
        $this->shouldCheckFileExistence = $condition;

        return $this;
    }

    public function shouldCheckFileExistence(mixed $state = null, ?object $relatedRecord = null): bool
    {
        return (bool) $this->evaluate($this->shouldCheckFileExistence, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }

    public function alt(string|TranslatableInterface|Closure|null $alt): static
    {
        $this->alt = $alt;

        return $this;
    }

    public function getAlt(mixed $state = null, ?object $relatedRecord = null): ?string
    {
        $alt = $this->translateText($this->evaluate($this->alt, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: true)));

        return $alt === null ? null : (string) $alt;
    }

    public function defaultImageUrl(string|Closure|null $url): static
    {
        $this->defaultImageUrl = $url;

        return $this;
    }

    public function getDefaultImageUrl(mixed $state = null, ?object $relatedRecord = null): ?string
    {
        return sanitize_url($this->evaluate($this->defaultImageUrl, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0)), ['http', 'https', 'data']);
    }

    /**
     * @param array<mixed>|Closure $attributes
     */
    public function extraImgAttributes(array|Closure $attributes, bool $merge = false): static
    {
        if ($merge) {
            $this->extraImgAttributes[] = $attributes;
        } else {
            $this->extraImgAttributes = [$attributes];
        }

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtraImgAttributes(mixed $state = null, ?object $relatedRecord = null): array
    {
        $parameters = $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0);
        $attributeBag = new ComponentAttributeBag();

        foreach ($this->extraImgAttributes as $extraImgAttributes) {
            $attributeBag = $attributeBag->merge($this->evaluate($extraImgAttributes, $parameters) ?: []);
        }

        return $attributeBag->getAttributes();
    }

    public function getExtraImgAttributeBag(mixed $state = null, ?object $relatedRecord = null): ComponentAttributeBag
    {
        return new ComponentAttributeBag(func_num_args() > 0 ? $this->getExtraImgAttributes($state, $relatedRecord) : $this->getExtraImgAttributes());
    }

    /**
     * An absolute or `data:` state is the URL itself; anything else is a path on the component's
     * disk, existence-checked and minted through the filesystem registry. Every emitted URL
     * passes `sanitize_url()`.
     */
    public function getImageUrl(?string $state = null, ?object $relatedRecord = null): ?string
    {
        if ($state === null) {
            return null;
        }

        if (filter_var($state, FILTER_VALIDATE_URL) !== false || str_starts_with($state, 'data:')) {
            return sanitize_url($state, ['http', 'https', 'data']);
        }

        // Security: asked before the disk is read, so a path an entry refuses never reaches the storage.
        if (! $this->canResolveStoredFile($state)) {
            $this->isFilePathRefused = true;

            return null;
        }

        $storage = $this->getDisk($state, $relatedRecord);

        try {
            if ($this->shouldCheckFileExistence($state, $relatedRecord) && ! $storage->fileExists($state)) {
                return null;
            }

            return $this->getFilesystemRegistry()->getFileUrl($storage, $state, $this->getVisibility($state, $relatedRecord));
        } catch (FilesystemException) {
            // A path a storage cannot answer for, or refuses to read, draws the default image rather than failing the page.
            return null;
        }
    }

    /**
     * Security: whether a URL may be minted for this path; an entry refuses one a client wrote.
     */
    protected function canResolveStoredFile(string $path): bool
    {
        return true;
    }

    /**
     * The state's images, one entry per state value, sliced to the limit: each value resolved to
     * a URL (a non-string or unresolvable value falls back to the default image), paired with
     * its alt text, the raw value the per-item tooltip and link closures are handed and the
     * record it was read off. A blank state renders the default image alone when one is set. A refused path is marked,
     * so no url() closure is asked to link to it.
     *
     * @return list<array{url: ?string, alt: ?string, state: mixed, relatedRecord: object|null, isRefused?: bool}>
     */
    public function getStateItems(): array
    {
        $values = $this->getWrappedState();

        if ($values === []) {
            $relatedRecord = $this->getRelatedRecord();
            $defaultImageUrl = $this->getDefaultImageUrl($this->getState(), $relatedRecord);

            return blank($defaultImageUrl) ? [] : [[
                'url' => $defaultImageUrl,
                'alt' => $this->getAlt(null, $relatedRecord),
                'state' => null,
                'relatedRecord' => $relatedRecord,
            ]];
        }

        $relatedRecords = $this->getRelatedRecordsForState($values);

        if ($this->getStateOverLimitCount() > 0) {
            $limit = $this->getLimit();
            $values = array_slice($values, 0, $limit);
            $relatedRecords = array_slice($relatedRecords, 0, $limit);
        }

        $this->isDrawingItems = true;
        $this->hasReportedRefusal = false;

        try {
            return $this->resolveImageItems($values, $relatedRecords);
        } finally {
            $this->isDrawingItems = false;
            $this->drawnStoredValues = [];
        }
    }

    /**
     * @param list<mixed>       $values
     * @param list<object|null> $relatedRecords
     *
     * @return list<array{url: ?string, alt: ?string, state: mixed, relatedRecord: object|null, isRefused: bool}>
     */
    private function resolveImageItems(array $values, array $relatedRecords): array
    {
        return array_map(
            function (mixed $value, ?object $relatedRecord): array {
                $this->isFilePathRefused = false;
                $url = filled($value) && is_string($value) ? $this->getImageUrl($value, $relatedRecord) : null;

                return [
                    'url' => $url ?? $this->getDefaultImageUrl($value, $relatedRecord),
                    'alt' => $this->getAlt($value, $relatedRecord),
                    'state' => $value,
                    'relatedRecord' => $relatedRecord,
                    'isRefused' => $this->isFilePathRefused,
                ];
            },
            $values,
            $relatedRecords,
        );
    }

    /**
     * @param Closure(): list<mixed> $read
     *
     * @return list<mixed>
     */
    private function readStoredValues(string $kind, Closure $read): array
    {
        return $this->isDrawingItems ? $this->drawnStoredValues[$kind] ??= $read() : $read();
    }

    public function getStateOverLimitCount(): int
    {
        $limit = $this->getLimit();

        if ($limit === null || $limit < 1) {
            return 0;
        }

        $count = count($this->getWrappedState());

        return $count > $limit ? $count - $limit : 0;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getExtraTemplateData(): array
    {
        $height = $this->getImageHeight() ?? $this->getDefaultImageHeight($this->isStacked());

        return [
            ...parent::getExtraTemplateData(),
            'height' => $height,
            'width' => $this->getImageWidth() ?? (($this->isCircular() || $this->isSquare()) ? $height : null),
        ];
    }

    abstract protected function getDefaultImageHeight(bool $isStacked): string;

    abstract protected function getRelatedRecord(): ?object;

    abstract public function getName(): ?string;
}

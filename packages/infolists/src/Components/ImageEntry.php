<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use Closure;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use ReflectionAttribute;
use ReflectionClass;
use Stringable;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\StoredValues;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasImageItems;
use Sylament\Support\Enums\TextSize;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

/**
 * A path gets a URL only when the record stores it where this entry stands, or when nothing a client sent can have made
 * it. A closure that builds a path out of `$get()`, such as `'covers/' . $get('file')`, hands the client that whole
 * folder, which nothing here can see.
 */
class ImageEntry extends Entry
{
    use CanWrap;
    use HasImageItems;

    protected string $template = '@SylamentInfolists/partials/ImageEntry/index.html.twig';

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
     * Security: a path gets a URL only when the record stores it where this entry stands, or when nothing a client sent
     * can have made it.
     */
    protected function canResolveStoredFile(string $path): bool
    {
        [$record, $segments] = $this->findStatePathBelowRecord();

        return ($record !== null && $this->isStoredAt($record, $segments, $path))
            || ! $this->mayBeWrittenByClient($record, $path);
    }

    /**
     * The nearest record around this entry, and the entry's path below it, resolved as its constant state is: a schema's
     * own record, else the one of the component around it.
     *
     * @return array{object|null, list<string>}
     */
    private function findStatePathBelowRecord(): array
    {
        $segments = $this->splitPath($this->getStatePath());
        $container = $this->getContainer();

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
     * @param list<string> $segments
     */
    private function isStoredAt(object $record, array $segments, string $path): bool
    {
        return $this->managerRegistry instanceof ManagerRegistry
            && $segments !== []
            && $this->isAmong($path, new StoredValues($this->managerRegistry)->read($record, $segments));
    }

    /**
     * Whether the path may come from a client: it stands somewhere in what the client writes where the database does not
     * hold it, or a form has written onto a record that still differs from the database.
     */
    private function mayBeWrittenByClient(?object $record, string $path): bool
    {
        $host = $this->getLiveComponentOrNull();

        if (! $host instanceof InteractsWithSchemas) {
            return $this->isConstantStateFromRawState();
        }

        if ($host->hasMappedRecord() && $this->managerRegistry instanceof ManagerRegistry) {
            $stored = new StoredValues($this->managerRegistry);

            if (($record !== null && ! $stored->isStored($record)) || $stored->hasChanges()) {
                return true;
            }
        }

        $cached = method_exists($host, 'getCachedSchemas') ? $host->getCachedSchemas() : [];
        $schemas = [$this->getRootContainer(), ...(is_array($cached) ? array_values($cached) : [])];
        $places = $this->findInClientState($host, $schemas, $path);

        // What is marked as the client's, and is found nowhere in its state, cannot be told apart from what it wrote.
        if ($places === []) {
            return $this->isConstantStateFromRawState();
        }

        return ! array_all($places, fn(array $place): bool => $this->isStoredInSchemas($schemas, $place, $path));
    }

    /**
     * Whether every record that a schema holds nearest to this place of the host's state stores the path there.
     *
     * @param array<mixed>  $schemas
     * @param list<string>  $place
     */
    private function isStoredInSchemas(array $schemas, array $place, string $path): bool
    {
        $nearest = [];
        $depth = -1;

        foreach ($schemas as $schema) {
            if (! $schema instanceof Schema) {
                continue;
            }

            $schemaPath = $this->splitPath($schema->getStatePath());
            $record = $schema->getRecord();

            if (! is_object($record) || count($schemaPath) < $depth || array_slice($place, 0, count($schemaPath)) !== $schemaPath) {
                continue;
            }

            if (count($schemaPath) > $depth) {
                $nearest = [];
                $depth = count($schemaPath);
            }

            $nearest[] = $record;
        }

        return $nearest !== []
            && array_all($nearest, fn(object $record): bool => $this->isStoredAt($record, array_slice($place, $depth), $path));
    }

    /**
     * Where the path stands in what a client writes: the host's writable props, and what a field's state casts make of
     * its value, which is what `$get()` answers.
     *
     * @param array<mixed> $schemas
     *
     * @return list<list<string>>
     */
    private function findInClientState(object $host, array $schemas, string $path): array
    {
        $places = [];

        for ($class = new ReflectionClass($host); $class !== false; $class = $class->getParentClass()) {
            foreach ($class->getProperties() as $property) {
                foreach ($property->getAttributes(LiveProp::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                    $liveProp = $attribute->newInstance();
                    $writablePaths = $liveProp->writablePaths();
                    $isWritten = $liveProp->isIdentityWritable() || $writablePaths !== [] || $liveProp->url() !== false;

                    if (! $isWritten || ! $property->isInitialized($host)) {
                        continue;
                    }

                    $value = $property->getValue($host);

                    // Only the writable paths of an object are the client's; walking all of one could follow its
                    // relations round and round.
                    if (is_object($value) && $writablePaths !== []) {
                        foreach (array_filter($writablePaths, is_string(...)) as $writablePath) {
                            $this->findInValue($this->getPropertyAccessor()->get($value, $writablePath), [$property->getName(), ...explode('.', $writablePath)], $path, $places);
                        }

                        continue;
                    }

                    $this->findInValue(is_object($value) && ! $value instanceof Stringable ? get_object_vars($value) : $value, [$property->getName()], $path, $places);
                }
            }
        }

        foreach ($schemas as $schema) {
            if (! $schema instanceof Schema) {
                continue;
            }

            foreach ($schema->getFlatComponents(withActions: false) as $component) {
                if ($component->isStateBound() && filled($component->getStatePath()) && $component->getStateCasts() !== []) {
                    $this->findInValue($component->getState(), $this->splitPath($component->getStatePath()), $path, $places);
                }
            }
        }

        return $places;
    }

    /**
     * @param list<string>       $at
     * @param list<list<string>> $places
     */
    private function findInValue(mixed $value, array $at, string $path, array &$places): void
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $this->findInValue($item, [...$at, (string) $key], $path, $places);
            }

            return;
        }

        if ($this->isAmong($path, [$value])) {
            $places[] = $at;
        }
    }

    /**
     * Whether the path is one of the values, or one of the parts `separator()` splits a value into.
     *
     * @param list<mixed> $values
     */
    private function isAmong(string $path, array $values): bool
    {
        $separator = $this->getSeparator();

        return array_any(
            $values,
            static fn(mixed $value): bool => (is_scalar($value) || $value instanceof Stringable)
                && ((string) $value === $path || ($separator !== null && $separator !== '' && in_array($path, explode($separator, (string) $value), true))),
        );
    }

    /**
     * @return list<string>
     */
    private function splitPath(?string $path): array
    {
        return blank($path) ? [] : explode('.', $path);
    }
}

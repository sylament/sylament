<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use Sylament\Website\CompileError;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads `utility-injection.yaml` beside the pages: the names each context's closures take, defined
 * once and shown by every `<UtilityInjection>` tag, parsed once per source root. It runs in the compile
 * only: the served kernel registers no class of `Page\`.
 */
final class UtilityInjectionReader
{
    public const string FILE = 'utility-injection.yaml';

    /**
     * @var array<string, array{sets: array<string, UtilitySet>, extras: array<string, UtilityExtra>}> by source root
     */
    private array $read = [];

    /**
     * The names a tag shows: its extras' first, then its set's, under the extras' method when it has one;
     * a set name the extras redefine shows once, as the extras define it.
     */
    public function resolve(string $sourceRoot, Tag $tag, string $path): UtilitySet
    {
        $data = $this->read($sourceRoot);
        $setId = $tag->attributes['set'] ?? null;
        $set = is_string($setId) ? $data['sets'][$setId] ?? null : null;

        if (! $set instanceof UtilitySet) {
            throw new CompileError($path, $tag->line, sprintf('unknown utility injection set "%s"; %s defines %s', is_string($setId) ? $setId : '', self::FILE, implode(', ', array_keys($data['sets']))));
        }

        $extrasId = $tag->attributes['extras'] ?? null;

        if ($extrasId === null) {
            return $set;
        }

        $extras = is_string($extrasId) ? $data['extras'][$extrasId] ?? null : null;

        if (! $extras instanceof UtilityExtra) {
            throw new CompileError($path, $tag->line, sprintf('unknown utility injection extras "%s"; %s defines %s', is_string($extrasId) ? $extrasId : '', self::FILE, implode(', ', array_keys($data['extras']))));
        }

        $redefined = array_map(static fn(UtilityName $name): string => $name->name, $extras->names);
        $setNames = array_filter($set->names, static fn(UtilityName $name): bool => ! in_array($name->name, $redefined, true));

        return new UtilitySet($set->title, [...$extras->names, ...$setNames], explode('::', (string) $extrasId)[1]);
    }

    /**
     * @return array<string, UtilitySet>
     */
    public function sets(string $sourceRoot): array
    {
        return $this->read($sourceRoot)['sets'];
    }

    /**
     * @return array<string, UtilityExtra> by `<ShortClass>::<method>`
     */
    public function extras(string $sourceRoot): array
    {
        return $this->read($sourceRoot)['extras'];
    }

    /**
     * @return array{sets: array<string, UtilitySet>, extras: array<string, UtilityExtra>}
     */
    private function read(string $sourceRoot): array
    {
        return $this->read[$sourceRoot] ??= $this->parse($sourceRoot);
    }

    /**
     * @return array{sets: array<string, UtilitySet>, extras: array<string, UtilityExtra>}
     */
    private function parse(string $sourceRoot): array
    {
        $file = $sourceRoot . '/' . self::FILE;

        if (! is_file($file)) {
            throw new CompileError(self::FILE, 1, 'the file is missing');
        }

        $contents = file_get_contents($file);

        if ($contents === false) {
            throw new CompileError(self::FILE, 1, 'the file cannot be read');
        }

        try {
            $data = Yaml::parse($contents);
        } catch (ParseException $parseException) {
            throw new CompileError(self::FILE, max(1, $parseException->getParsedLine()), 'not valid YAML: ' . $parseException->getMessage(), $parseException);
        }

        $keys = is_array($data) ? array_keys($data) : [];
        sort($keys);

        if (! is_array($data) || $keys !== ['extras', 'sets']) {
            throw new CompileError(self::FILE, 1, 'the file must be a map of sets and extras');
        }

        $sets = [];

        foreach ($this->entries($data['sets'], 'sets', 'sets') as $id => $set) {
            $entry = $this->entry($set, "sets.{$id}", ['title', 'names'], 'a set', 'title and names');

            $sets[$id] = new UtilitySet($this->text($entry, "sets.{$id}", 'title'), $this->names($entry['names'], "sets.{$id}.names"));
        }

        $extras = [];

        foreach ($this->entries($data['extras'], 'extras', 'extras') as $id => $extra) {
            if (preg_match('/^(\w+)::\w+$/', $id, $match) !== 1) {
                throw new CompileError(self::FILE, 1, "extras.{$id}: the id must be <ShortClass>::<method>");
            }

            $entry = $this->entry($extra, "extras.{$id}", ['class', 'names'], 'an extras', 'class and names');
            $class = $entry['class'];

            if (! is_string($class) || ! class_exists($class)) {
                throw new CompileError(self::FILE, 1, "extras.{$id}.class: needs the name of an existing class");
            }

            $extras[$id] = new UtilityExtra($class, $this->names($entry['names'], "extras.{$id}.names"));
        }

        return ['sets' => $sets, 'extras' => $extras];
    }

    /**
     * @return array<string, mixed> the entries by id
     */
    private function entries(mixed $value, string $path, string $what): array
    {
        if (! is_array($value)) {
            throw new CompileError(self::FILE, 1, "{$path}: must be a map of {$what}");
        }

        $entries = [];

        foreach ($value as $id => $entry) {
            $entries[(string) $id] = $entry;
        }

        return $entries;
    }

    /**
     * @param list<string> $keys the keys the entry holds, each of them required
     *
     * @return array<string, mixed>
     */
    private function entry(mixed $value, string $path, array $keys, string $what, string $listed): array
    {
        if (! is_array($value)) {
            throw new CompileError(self::FILE, 1, "{$path}: must be a map of {$listed}");
        }

        $entry = array_fill_keys($keys, null);

        foreach ($value as $key => $item) {
            if (! in_array($key, $keys, true)) {
                throw new CompileError(self::FILE, 1, sprintf('%s.%s: is no key of %s', $path, $key, $what));
            }

            $entry[$key] = $item;
        }

        return $entry;
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function text(array $entry, string $path, string $key): string
    {
        $text = $entry[$key] ?? null;

        if (! is_string($text) || $text === '') {
            throw new CompileError(self::FILE, 1, "{$path}.{$key}: needs a non-empty string");
        }

        return $text;
    }

    /**
     * @return list<UtilityName>
     */
    private function names(mixed $entries, string $path): array
    {
        if (! is_array($entries) || $entries === [] || ! array_is_list($entries)) {
            throw new CompileError(self::FILE, 1, "{$path}: needs a non-empty list");
        }

        return array_map(function (mixed $entry, int $index) use ($path): UtilityName {
            $where = "{$path}.{$index}";
            $fields = $this->entry($entry, $where, ['name', 'type', 'description'], 'a name', 'name, type and description');
            $name = $this->text($fields, $where, 'name');

            if (preg_match('/^[A-Za-z_]\w*$/', $name) !== 1) {
                throw new CompileError(self::FILE, 1, "{$where}.name: needs a name without its \$");
            }

            return new UtilityName($name, $this->text($fields, $where, 'type'), $this->text($fields, $where, 'description'));
        }, $entries, array_keys($entries));
    }
}

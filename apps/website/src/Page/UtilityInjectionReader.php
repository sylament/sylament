<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use Sylament\Website\CompileError;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads `utility-injection.yaml` beside the pages: the names each context's closures take, defined
 * once and shown by every `<UtilityInjection>` tag. It runs in the compile only: the served kernel
 * registers no class of `Page\`.
 */
final readonly class UtilityInjectionReader
{
    public const string FILE = 'utility-injection.yaml';

    /**
     * The names a tag shows: its set's, then its extras'.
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

        return new UtilitySet($set->title, [...$set->names, ...$extras->names]);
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

        if (! is_array($data) || array_keys($data) !== ['sets', 'extras'] || ! is_array($data['sets']) || ! is_array($data['extras'])) {
            throw new CompileError(self::FILE, 1, 'the file must be a map of sets and extras');
        }

        $sets = [];

        foreach ($data['sets'] as $id => $set) {
            $title = is_array($set) ? $set['title'] ?? null : null;

            if (! is_string($title) || $title === '' || count($set) !== 2) {
                throw new CompileError(self::FILE, 1, sprintf('the set [%s] needs a title and names', $id));
            }

            $sets[(string) $id] = new UtilitySet($title, $this->names($set['names'] ?? null, sprintf('the set [%s]', $id)));
        }

        $extras = [];

        foreach ($data['extras'] as $id => $extra) {
            $class = is_array($extra) ? $extra['class'] ?? null : null;

            if (! is_string($class) || ! class_exists($class) || count($extra) !== 2) {
                throw new CompileError(self::FILE, 1, sprintf('the extras [%s] need the class that declares the method, and names', $id));
            }

            $extras[(string) $id] = new UtilityExtra($class, $this->names($extra['names'] ?? null, sprintf('the extras [%s]', $id)));
        }

        return ['sets' => $sets, 'extras' => $extras];
    }

    /**
     * @return list<UtilityName>
     */
    private function names(mixed $entries, string $owner): array
    {
        if (! is_array($entries) || $entries === [] || ! array_is_list($entries)) {
            throw new CompileError(self::FILE, 1, sprintf('%s needs a non-empty list of names', $owner));
        }

        return array_map(static function (mixed $entry) use ($owner): UtilityName {
            $name = is_array($entry) ? $entry['name'] ?? null : null;
            $type = is_array($entry) ? $entry['type'] ?? null : null;
            $description = is_array($entry) ? $entry['description'] ?? null : null;

            if (! is_string($name) || preg_match('/^[A-Za-z_]\w*$/', $name) !== 1 || ! is_string($type) || $type === '' || ! is_string($description) || $description === '' || count($entry) !== 3) {
                throw new CompileError(self::FILE, 1, sprintf('%s lists a name that needs a name without its $, a type and a description', $owner));
            }

            return new UtilityName($name, $type, $description);
        }, $entries);
    }
}

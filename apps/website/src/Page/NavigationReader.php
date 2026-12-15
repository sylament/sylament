<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use Sylament\Website\CompileError;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads `navigation.yaml` beside the pages. It runs in the compile only: the served kernel
 * registers no class of `Page\`.
 */
final readonly class NavigationReader
{
    private const string FILE = 'navigation.yaml';

    private const string BAD_ENTRY = 'an entry must be a page path or a map with a label and pages';

    private const int DEEPEST_GROUP = 1;

    private const string ROOT_PAGE = 'index';

    /**
     * @param list<Page> $pages every page the source holds
     */
    public function read(string $sourceRoot, array $pages): Navigation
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
            $list = Yaml::parse($contents);
        } catch (ParseException $parseException) {
            throw new CompileError(self::FILE, max(1, $parseException->getParsedLine()), 'not valid YAML: ' . $parseException->getMessage(), $parseException);
        }

        if (! is_array($list) || ! array_is_list($list)) {
            throw new CompileError(self::FILE, 1, 'the file must be a list');
        }

        $byPath = [];

        foreach ($pages as $page) {
            $byPath[$page->path] = $page;
        }

        $lines = preg_split('/\R/', $contents) ?: [];
        $occurrences = [];
        $at = static function (string $needle, string $pattern) use ($lines, &$occurrences): int {
            $occurrences[$needle] = ($occurrences[$needle] ?? 0) + 1;

            return self::lineOf($lines, $pattern, $occurrences[$needle]);
        };

        $seen = [];
        $page = static function (mixed $path, bool $inGroup = false) use ($byPath, &$seen, $at, $lines): Page {
            if (! is_string($path) || $path === '') {
                throw new CompileError(self::FILE, is_scalar($path) ? self::lineOf($lines, '/^\s*-\s+' . preg_quote(var_export($path, true), '/') . '\s*(#.*)?$/', 1) : 1, self::BAD_ENTRY);
            }

            $line = $at('page ' . $path, self::pagePattern($path));

            if (isset($seen[$path])) {
                throw new CompileError(self::FILE, $line, sprintf('the page [%s] is listed twice', $path));
            }

            if ($path === self::ROOT_PAGE && $inGroup) {
                throw new CompileError(self::FILE, $line, sprintf('the page [%s] is the docs home and cannot sit in a group', $path));
            }

            $seen[$path] = true;

            return $byPath[$path] ?? throw new CompileError(self::FILE, $line, sprintf('the page [%s] is listed but has no file', $path));
        };

        $labels = [];
        $group = static function (array $entry, int $depth, string $parent) use ($page, &$group, $at, &$labels): NavigationGroup {
            $label = $entry['label'] ?? null;
            $paths = $entry['pages'] ?? null;

            if (! is_string($label) || $label === '' || ! is_array($paths) || count($entry) !== 2) {
                throw new CompileError(self::FILE, 1, self::BAD_ENTRY);
            }

            $line = $at('label ' . $label, self::labelPattern($label));

            if ($paths === [] || ! array_is_list($paths)) {
                throw new CompileError(self::FILE, $line, sprintf('the group [%s] needs a non-empty list of pages', $label));
            }

            if ($depth > self::DEEPEST_GROUP) {
                throw new CompileError(self::FILE, $line, sprintf('the group [%s] sits in a subgroup, which holds pages only', $label));
            }

            if (isset($labels[$parent][$label])) {
                throw new CompileError(self::FILE, $line, sprintf('the label [%s] is on two groups', $label));
            }

            $labels[$parent][$label] = true;

            return new NavigationGroup($label, array_map(
                static fn(mixed $item): Page|NavigationGroup => is_array($item) ? $group($item, $depth + 1, $label) : $page($item, true),
                $paths,
            ));
        };

        $entries = [];
        $inGroup = false;

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                $listed = $page($entry);
                $entries[] = $listed;

                if ($inGroup) {
                    throw new CompileError(self::FILE, self::lineOf($lines, self::pagePattern($listed->path), 1), sprintf('the page [%s] must be listed before the first group', $listed->path));
                }

                continue;
            }

            $inGroup = true;
            $entries[] = $group($entry, 0, '');
        }

        foreach ($byPath as $path => $_) {
            if (! isset($seen[$path])) {
                throw new CompileError(self::FILE, 1, sprintf('the page [%s] is not listed', $path));
            }
        }

        return new Navigation($entries);
    }

    /**
     * Symfony's YAML parser gives a valid document no node lines, so an error finds its entry in the raw source:
     * the line of the nth entry that matches, or line 1 when none does.
     *
     * @param list<string> $lines
     */
    private static function lineOf(array $lines, string $pattern, int $occurrence): int
    {
        foreach ($lines as $index => $line) {
            if (preg_match($pattern, $line) === 1 && --$occurrence === 0) {
                return $index + 1;
            }
        }

        return 1;
    }

    private static function pagePattern(string $path): string
    {
        return '/^\s*-\s+([\'"]?)' . preg_quote($path, '/') . '\1\s*(#.*)?$/';
    }

    private static function labelPattern(string $label): string
    {
        return '/^\s*(?:-\s+)?label:\s*([\'"]?)' . preg_quote($label, '/') . '\1\s*(#.*)?$/';
    }
}

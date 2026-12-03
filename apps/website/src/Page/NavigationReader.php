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

        $seen = [];
        $page = static function (mixed $path) use ($byPath, &$seen): Page {
            if (! is_string($path) || $path === '') {
                throw new CompileError(self::FILE, 1, self::BAD_ENTRY);
            }

            if (isset($seen[$path])) {
                throw new CompileError(self::FILE, 1, sprintf('the page [%s] is listed twice', $path));
            }

            $seen[$path] = true;

            return $byPath[$path] ?? throw new CompileError(self::FILE, 1, sprintf('the page [%s] is listed but has no file', $path));
        };

        $entries = [];
        $inGroup = false;

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                $listed = $page($entry);
                $entries[] = $listed;

                if ($inGroup) {
                    throw new CompileError(self::FILE, 1, sprintf('the page [%s] must be listed before the first group', $listed->path));
                }

                continue;
            }

            $label = $entry['label'] ?? null;
            $paths = $entry['pages'] ?? null;

            if (! is_string($label) || $label === '' || ! is_array($paths) || count($entry) !== 2) {
                throw new CompileError(self::FILE, 1, self::BAD_ENTRY);
            }

            if ($paths === [] || ! array_is_list($paths)) {
                throw new CompileError(self::FILE, 1, sprintf('the group [%s] needs a non-empty list of pages', $label));
            }

            $inGroup = true;
            $entries[] = new NavigationGroup($label, array_map($page, $paths));
        }

        foreach ($byPath as $path => $_) {
            if (! isset($seen[$path])) {
                throw new CompileError(self::FILE, 1, sprintf('the page [%s] is not listed', $path));
            }
        }

        return new Navigation($entries);
    }
}

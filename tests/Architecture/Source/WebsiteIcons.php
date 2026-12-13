<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Source;

use Sylament\Tests\Architecture\CaseExactPaths;
use Sylament\Tests\Architecture\TrackedFiles;

use function dirname;

/**
 * The heroicons shipped code and the docs examples name, against the ones the website commits.
 */
final class WebsiteIcons
{
    public const string DIRECTORY = 'apps/website/assets/icons/heroicons';

    /**
     * @return list<string> every `heroicons:` name a package's PHP or Twig, or a docs example file, spells out; a page's prose draws nothing
     */
    public static function named(string $root): array
    {
        $names = [];

        foreach (TrackedFiles::in($root) as $file) {
            if (1 !== preg_match('~^(packages/[^/]+/(src/.+\.php|templates/.+\.twig)|docs/public/.+(?<!\.md))$~', $file)) {
                continue;
            }

            preg_match_all('/heroicons:([a-z0-9-]+)/', (string) file_get_contents($root . '/' . $file), $matches);

            foreach ($matches[1] as $name) {
                $names[$name] = true;
            }
        }

        $names = array_map(strval(...), array_keys($names));
        sort($names);

        return $names;
    }

    /**
     * @param list<string> $names
     *
     * @return list<string> the names with no committed SVG
     */
    public static function missing(string $root, array $names): array
    {
        $exactPaths = new CaseExactPaths();

        return array_values(array_filter(
            $names,
            static fn(string $name): bool => !$exactPaths->exists($root . '/' . self::DIRECTORY . '/' . $name . '.svg'),
        ));
    }

    public static function root(): string
    {
        return dirname(__DIR__, 3);
    }
}

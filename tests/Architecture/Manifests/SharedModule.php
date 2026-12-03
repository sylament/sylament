<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Manifests;

use JsonException;
use SplFileInfo;
use Symfony\Component\Finder\Finder;
use UnexpectedValueException;

/**
 * Checks that the code the asset workspaces share exists once: support's `@sylament/support` utilities, which a copy
 * would turn into a second module instance, and its declarations' public exports; Biome's `noRestrictedImports`
 * refuses an import of another package's file by path.
 */
final class SharedModule
{
    private const string OWNER = 'support';

    /**
     * @return list<string> each file under another workspace's `src/utils/` named like one of support's utilities,
     *                      relative to the packages directory
     *
     * @throws JsonException
     * @throws UnexpectedValueException when support has no utility, so the scan would pass vacuously
     */
    public static function copiedUtilities(string $packages): array
    {
        $names = [];

        foreach (self::utilities($packages . '/' . self::OWNER . '/assets') as $file) {
            $names[] = $file->getFilename();
        }

        if ([] === $names) {
            throw new UnexpectedValueException("{$packages}/" . self::OWNER . '/assets/src/utils holds no utility.');
        }

        $copies = [];

        foreach (ImportedLibraries::workspaces($packages) as $package => $assets) {
            if (self::OWNER === $package) {
                continue;
            }

            foreach (self::utilities($assets) as $file) {
                if (in_array($file->getFilename(), $names, true)) {
                    $copies[] = mb_substr($file->getPathname(), mb_strlen($packages) + 1);
                }
            }
        }

        sort($copies);

        return $copies;
    }

    /**
     * @return array{named: list<string>, star: list<string>} the names a declaration file exports, and the modules it
     *                                                         re-exports whole
     */
    public static function declarationExports(string $declaration): array
    {
        preg_match_all('/\bexport\s+(?:type\s+)?\{([^}]*)\}/', $declaration, $lists);
        preg_match_all('/\bexport\s+(?:type\s+)?\*\s+from\s*(["\'])([^"\']+)\1/', $declaration, $stars);
        $named = [];

        foreach ($lists[1] as $list) {
            foreach (explode(',', $list) as $item) {
                $item = mb_trim(preg_replace('/^type\s+/', '', mb_trim($item)) ?? '');

                if ('' !== $item) {
                    $named[] = preg_split('/\s+as\s+/', $item)[1] ?? $item;
                }
            }
        }

        return ['named' => $named, 'star' => $stars[2]];
    }

    /**
     * @return iterable<SplFileInfo>
     */
    private static function utilities(string $assets): iterable
    {
        return is_dir("{$assets}/src/utils") ? Finder::create()->files()->in("{$assets}/src/utils")->sortByName() : [];
    }
}

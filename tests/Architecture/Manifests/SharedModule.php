<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Manifests;

use JsonException;
use SplFileInfo;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use UnexpectedValueException;

/**
 * Checks that the code the asset workspaces share exists once: support's `@sylament/support` utilities, which a copy
 * or a dist import of another package's file by path would turn into a second module instance, its declarations'
 * public exports, and the build script every workspace runs.
 */
final class SharedModule
{
    private const string OWNER = 'support';

    private const string BUILD_SCRIPT = 'scripts/build-js.mjs';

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
     * @return list<string> each relative specifier a dist file imports that resolves outside its own package
     *
     * @throws JsonException
     */
    public static function relativeImportsLeavingPackage(string $packages): array
    {
        $imports = [];

        foreach (ImportedLibraries::workspaces($packages) as $assets) {
            $package = Path::canonicalize(dirname($assets));

            foreach (ImportedLibraries::distFiles($assets) as $path => $source) {
                foreach (ImportedLibraries::relativeSpecifiersIn($source) as $specifier) {
                    if (!Path::isBasePath($package, Path::join(dirname($path), $specifier))) {
                        $imports[] = mb_substr($path, mb_strlen($packages) + 1) . " imports {$specifier}";
                    }
                }
            }
        }

        sort($imports);

        return $imports;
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
     * @return list<string> each workspace whose build script differs from support's, or that has none
     *
     * @throws JsonException
     */
    public static function divergentBuildScripts(string $packages): array
    {
        $workspaces = ImportedLibraries::workspaces($packages);
        $reference = self::read($workspaces[self::OWNER] . '/' . self::BUILD_SCRIPT);
        $divergent = [];

        foreach ($workspaces as $package => $assets) {
            $path = "{$assets}/" . self::BUILD_SCRIPT;

            if (!is_file($path)) {
                $divergent[] = "{$package} has no assets/" . self::BUILD_SCRIPT;
            } elseif (self::read($path) !== $reference) {
                $divergent[] = "{$package}/assets/" . self::BUILD_SCRIPT . ' differs from ' . self::OWNER . "'s";
            }
        }

        return $divergent;
    }

    /**
     * @return iterable<SplFileInfo>
     */
    private static function utilities(string $assets): iterable
    {
        return is_dir("{$assets}/src/utils") ? Finder::create()->files()->in("{$assets}/src/utils")->sortByName() : [];
    }

    private static function read(string $path): string
    {
        $contents = is_file($path) ? file_get_contents($path) : false;

        if (false === $contents) {
            throw new UnexpectedValueException("Unable to read {$path}.");
        }

        return $contents;
    }
}

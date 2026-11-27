<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Source;

use LogicException;
use Symfony\Component\Finder\Finder;

/**
 * Reads the render-hook constants of every package's `src/Twig/*RenderHook.php`, the hook names its templates pass
 * as literals, and the constants its PHP hands `RenderHook::make()`, for the scan that keeps the two sides matched.
 */
final class RenderHookNames
{
    public static function packagesDirectory(): string
    {
        return dirname(__DIR__, 3) . '/packages';
    }

    /**
     * @return list<string> each constant no `sy_render_hook()` literal and no `RenderHook::make()` renders, as `Class::NAME (value)`
     */
    public static function unrendered(string $packagesDirectory): array
    {
        $renderedValues = [];

        foreach (self::templateLiterals($packagesDirectory) as $literal) {
            if ($literal['function'] === 'sy_render_hook') {
                $renderedValues[$literal['name']] = true;
            }
        }

        $madeConstants = array_fill_keys(self::madeConstants($packagesDirectory), true);

        $unrendered = [];

        foreach (self::constants($packagesDirectory) as $constant => $value) {
            if (!isset($renderedValues[$value]) && !isset($madeConstants[$constant])) {
                $unrendered[] = "{$constant} ({$value})";
            }
        }

        return $unrendered;
    }

    /**
     * @return list<string> each literal hook name a template passes that no constant carries, as `path: name`
     */
    public static function unknown(string $packagesDirectory): array
    {
        $values = array_fill_keys(array_values(self::constants($packagesDirectory)), true);

        $unknown = [];

        foreach (self::templateLiterals($packagesDirectory) as $literal) {
            if (!isset($values[$literal['name']])) {
                $unknown[] = "{$literal['file']}: {$literal['name']}";
            }
        }

        return $unknown;
    }

    /**
     * @return array<string, string> each constant's value, keyed `Class::NAME` by the class's short name
     *
     * @throws LogicException for a constant, of any declared type, whose value is not a single-quoted literal, since the scan could not read it and would skip it silently
     */
    private static function constants(string $packagesDirectory): array
    {
        $constants = [];

        foreach (glob($packagesDirectory . '/*/src/Twig/*RenderHook.php') ?: [] as $file) {
            preg_match_all('/\bconst\s+(?:[\w\\\\|&?()]+\s+)?([A-Z][A-Z0-9_]*)\s*=\s*([^;]*);/', (string) file_get_contents($file), $matches, PREG_SET_ORDER);

            foreach ($matches as [, $name, $expression]) {
                $constant = basename($file, '.php') . '::' . $name;

                if (preg_match('/^\'([^\'\\\\]*)\'$/', mb_trim($expression), $literal) !== 1) {
                    throw new LogicException(sprintf('The scan reads only a single-quoted literal as a render-hook value, and %s is declared as [%s]; write it as a single-quoted literal.', $constant, mb_trim($expression)));
                }

                $constants[$constant] = $literal[1];
            }
        }

        return $constants;
    }

    /**
     * @return list<array{file: string, function: string, name: string}> every hook name a template passes as a string literal outside a `{# … #}` comment, relative to the packages directory
     */
    private static function templateLiterals(string $packagesDirectory): array
    {
        $literals = [];

        foreach (glob($packagesDirectory . '/*/templates') ?: [] as $directory) {
            foreach (Finder::create()->files()->in($directory)->name('*.twig')->sortByName() as $file) {
                preg_match_all('/\b(sy_render_hook|sy_has_render_hook)\(\s*([\'"])(.*?)\2/', preg_replace('/\{#.*?#\}/s', '', $file->getContents()) ?? throw new LogicException(sprintf('%s could not be read.', $file->getPathname())), $matches, PREG_SET_ORDER);

                foreach ($matches as [, $function, , $name]) {
                    $literals[] = ['file' => str_replace($packagesDirectory . '/', '', $file->getPathname()), 'function' => $function, 'name' => $name];
                }
            }
        }

        return $literals;
    }

    /**
     * @return list<string> every `<X>RenderHook::NAME` a package's PHP hands `RenderHook::make()`, keyed by the class's short name
     */
    private static function madeConstants(string $packagesDirectory): array
    {
        $constants = [];

        foreach (glob($packagesDirectory . '/*/src') ?: [] as $directory) {
            foreach (Finder::create()->files()->in($directory)->name('*.php') as $file) {
                preg_match_all('/\bRenderHook::make\(\s*(?:\\\\?\w+\\\\)*(\w+RenderHook)::([A-Z][A-Z0-9_]*)\b/', $file->getContents(), $matches, PREG_SET_ORDER);

                foreach ($matches as [, $class, $name]) {
                    $constants[] = "{$class}::{$name}";
                }
            }
        }

        return $constants;
    }
}

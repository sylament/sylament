<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Templates;

use Twig\Extension\AttributeExtension;
use Twig\Extension\ExtensionInterface;

/**
 * Reads the global Twig names the bundles' own extensions register, for the scan of their prefix.
 */
final class TwigNames
{
    private const string ALLOWED = '/^(sy_[a-z0-9_]+|sylament_styles)$/';

    /**
     * @param iterable<ExtensionInterface> $extensions
     *
     * @return list<array{kind: string, name: string, extension: class-string}>
     */
    public static function registeredBySylament(iterable $extensions): array
    {
        $names = [];

        foreach ($extensions as $extension) {
            $owner = self::owner($extension);

            if (! str_starts_with($owner, 'Sylament\\') || str_starts_with($owner, 'Sylament\\Tests\\')) {
                continue;
            }

            foreach ($extension->getFunctions() as $function) {
                $names[] = ['kind' => 'function', 'name' => $function->getName(), 'extension' => $owner];
            }

            foreach ($extension->getFilters() as $filter) {
                $names[] = ['kind' => 'filter', 'name' => $filter->getName(), 'extension' => $owner];
            }

            foreach ($extension->getTests() as $test) {
                $names[] = ['kind' => 'test', 'name' => $test->getName(), 'extension' => $owner];
            }
        }

        return $names;
    }

    /**
     * @return class-string the class that declares the extension's names: an `AttributeExtension`'s attribute class, else the extension's own
     */
    public static function owner(ExtensionInterface $extension): string
    {
        return $extension instanceof AttributeExtension ? $extension->getClass() : $extension::class;
    }

    /**
     * @param list<array{kind: string, name: string, extension: class-string}> $names
     *
     * @return list<string> each name that is neither `sylament_styles` nor `sy_<snake_case>`, with its kind and extension
     */
    public static function unprefixed(array $names): array
    {
        $offending = [];

        foreach ($names as $entry) {
            if (preg_match(self::ALLOWED, $entry['name']) !== 1) {
                $offending[] = "{$entry['kind']} {$entry['name']} ({$entry['extension']})";
            }
        }

        return $offending;
    }
}

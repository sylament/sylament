<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Assert;
use Sylament\Infolists\Components\ImageEntry;
use Sylament\Support\Filesystem\FilesystemRegistry;
use Sylament\Tables\Testing\Testable;
use Symfony\Component\DomCrawler\Crawler;
use Throwable;

/**
 * What a test of an {@see ImageEntry} over a {@see RecordingStorage} does to a page and reads off it.
 */
final class ImageProbe
{
    /**
     * @return Closure(ImageEntry): ImageEntry
     */
    public static function vaulted(FilesystemRegistry $registry): Closure
    {
        return static function (ImageEntry $entry) use ($registry): ImageEntry {
            $entry->setFilesystemRegistry($registry);

            return $entry;
        };
    }

    /**
     * The messages `trigger_error()` raised as a user warning while the closure ran, which a kernel in debug throws.
     *
     * @return list<string>
     */
    public static function warnings(Closure $run): array
    {
        $warnings = [];
        set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        }, E_USER_WARNING);

        try {
            $run();
        } finally {
            restore_error_handler();
        }

        return $warnings;
    }

    /**
     * The path of each image drawn, or `-` for one with no URL.
     *
     * @return list<string>
     */
    public static function shown(Crawler $page): array
    {
        return $page->filter('.sy-in-image img')->each(static function (Crawler $image): string {
            $url = $image->attr('src') ?? '';

            return $url === '' ? '-' : (string) preg_replace('#^https://files\.example\.com/(.*)\?expires=\d+$#', '$1', $url);
        });
    }

    /**
     * The page at each moment a client has a say: loaded, a path typed, a save the record refused as a whole, and the
     * request after it, which reads the record anew as a request of an application does.
     *
     * @param Closure(): EntityManagerInterface $entityManager the current kernel's
     * @param Closure(Testable): mixed $type
     *
     * @return array{load: list<string>, typed: list<string>, refused: list<string>, after: list<string>}
     */
    public static function moments(Testable $component, Closure $entityManager, Closure $type): array
    {
        $load = self::shown($component->render()->crawler());

        $type($component);
        $component->call('refresh');
        $typed = self::shown($component->render()->crawler());

        $component->set('data.title', 'refuse');

        try {
            $component->call('save');
        } catch (Throwable $exception) {
            Assert::assertStringContainsString('Unprocessable', (string) $exception);
        }

        $refused = self::shown($component->render()->crawler());

        // The kernel is not rebooted after a request that threw, so the record a form wrote onto is still managed.
        $entityManager()->clear();
        $component->call('refresh');

        return ['load' => $load, 'typed' => $typed, 'refused' => $refused, 'after' => self::shown($component->render()->crawler())];
    }

    /**
     * @return Closure(Testable): mixed
     */
    public static function type(string $path, mixed $value = 'secret.png'): Closure
    {
        return static fn(Testable $component): mixed => $component->set($path, $value);
    }

    /**
     * Types into the first item of a repeater.
     *
     * @return Closure(Testable): mixed
     */
    public static function typeIntoFirstItem(string $repeater, string $field): Closure
    {
        return static function (Testable $component) use ($repeater, $field): mixed {
            /** @var PosterPage $page */
            $page = $component->component();
            /** @var array<string, mixed> $items */
            $items = $page->data[$repeater];

            return $component->set("data.{$repeater}." . array_key_first($items) . ".{$field}", 'secret.png');
        };
    }
}

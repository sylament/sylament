<?php

declare(strict_types=1);

namespace Sylament\Tests\Infrastructure\Website;

use RuntimeException;
use Sylament\Website\Example\ExampleClassLoader;
use Sylament\Website\Kernel;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

/**
 * The docs application's own kernel, booted by `tests/Website/` through `KERNEL_CLASS` so a
 * test drives a docs host in-process; the suite's fixture kernel stays the kernel of every
 * other test.
 */
final class DocsKernel extends Kernel
{
    private static ?string $source = null;

    /**
     * `KernelTestCase` passes its own environment, which the docs app does not define, so every
     * environment but `prod`, the one `served()` asks for, boots `docs` with debug on.
     */
    public function __construct(string $environment = 'docs', bool $debug = true)
    {
        $served = $environment === 'prod';

        parent::__construct(
            self::$source ?? throw new RuntimeException('Call DocsKernel::useSource() before booting it.'),
            $served ? 'prod' : 'docs',
            debug: $served ? $debug : true,
        );
    }

    /**
     * The kernel `public/index.php` serves (`prod`, debug off) over the source `useSource()`
     * registered, for a test that sends it a request in the test process; built as a bare
     * `Kernel`, it would share the container class of every other root served in the process.
     */
    public static function served(): self
    {
        return new self('prod', debug: false);
    }

    /**
     * Registers the example files of `$files` (path under the source root => contents) and the
     * real fixtures as the docs source, and points the kernel's writable directory at the run's own.
     *
     * @param array<string, string> $files
     */
    public static function useSource(string $directory, array $files): void
    {
        $filesystem = new Filesystem();
        $filesystem->remove($directory);

        foreach ([...self::fixtures(), ...$files] as $path => $contents) {
            $filesystem->dumpFile("{$directory}/source/{$path}", $contents);
        }

        self::$source = "{$directory}/source";
        putenv("SYLAMENT_DOCS_VAR={$directory}/var");
        ExampleClassLoader::reset();
        ExampleClassLoader::register(self::$source);

        $_SERVER['KERNEL_CLASS'] = $_ENV['KERNEL_CLASS'] = self::class;
    }

    /**
     * The real `docs/public/fixtures/` files (path under the source root => contents): the docs
     * kernel maps their entities, so every source root it boots on carries them.
     *
     * @return array<string, string>
     */
    public static function fixtures(): array
    {
        $root = dirname(__DIR__, 3) . '/docs/public';
        $files = [];

        foreach (Finder::create()->files()->in("{$root}/fixtures")->sortByName() as $file) {
            $files['fixtures/' . $file->getRelativePathname()] = $file->getContents();
        }

        return $files;
    }

    /**
     * A container dumps every path under its directory's ancestors relative to its own file, so
     * two source roots that compile alike would share the class the process declared first, and
     * with it the first root's paths.
     */
    protected function getContainerClass(): string
    {
        return parent::getContainerClass() . hash('xxh3', $this->getCacheDir());
    }

    public static function restore(): void
    {
        self::$source = null;
        putenv('SYLAMENT_DOCS_VAR');
        $_SERVER['KERNEL_CLASS'] = $_ENV['KERNEL_CLASS'] = \Sylament\Tests\Fixtures\Kernel::class;
        ExampleClassLoader::reset();
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Writes the example class map the server registers instead of parsing the examples.
 */
final readonly class ClassMapWriter
{
    public function __construct(
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    public function write(string $out): void
    {
        $this->filesystem->dumpFile(
            "{$out}/example-classes.php",
            "<?php\n\nreturn " . var_export(ExampleClassLoader::exportMap(), true) . ";\n",
        );
    }
}

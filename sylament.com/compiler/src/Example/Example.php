<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

/**
 * One example file, `<name>.php` or `<name>.html.twig` under the source root, with what it returned or holds.
 */
final readonly class Example
{
    /**
     * @param string $name  relative to the source root, without the extension
     * @param string $file  the absolute, resolved path
     * @param mixed  $value what the PHP file returned, or the Twig template's source
     */
    public function __construct(
        public string $name,
        public string $file,
        public ExampleKind $kind,
        public mixed $value,
    ) {
    }
}

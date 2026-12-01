<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The importmap of the docs site: every bare specifier a shipped dist file imports, mapped to a URL.
 */
final readonly class Importmap
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/config/importmap.php')]
        private string $file,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function entries(): array
    {
        $entries = require $this->file;

        if (! is_array($entries) || ! array_all($entries, static fn (mixed $url, int|string $specifier): bool => is_string($specifier) && is_string($url))) {
            throw new LogicException(sprintf('%s must return a map of bare specifiers to URLs.', $this->file));
        }

        /** @var array<string, string> $entries */
        return $entries;
    }

    /**
     * The bare specifiers a module imports, statically or dynamically, in order of first use: a relative,
     * root-absolute or full URL needs no importmap entry.
     *
     * @return list<string>
     */
    public static function bareSpecifiersIn(string $js): array
    {
        preg_match_all('/(?:\bfrom|\bimport)\s*\(?\s*(["\'])([^"\'\n]+)\1/', $js, $matches);

        return array_values(array_unique(array_filter(
            $matches[2],
            static fn (string $specifier): bool => preg_match('#^(?:\.{0,2}/|[A-Za-z][A-Za-z0-9+.-]*:)#', $specifier) !== 1,
        )));
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Panels\Pages\Concerns;

use LogicException;
use SensitiveParameter;
use Sylament\Schemas\Schema;

/**
 * @internal the refusal of the pages with a mutate hook: a path the hook added to the validated state that no component of
 * the form maps, which the mapping would drop
 */
trait RefusesUnmappedFormData
{
    /**
     * @param array<string, mixed> $state   the validated state the hook was handed
     * @param array<string, mixed> $data    the hook's answer
     * @param string               $message a sprintf() format of the page's class and the paths
     *
     * @throws LogicException when the hook added a path no component of the form maps
     */
    private function refuseUnmappedFormData(Schema $schema, #[SensitiveParameter] array $state, #[SensitiveParameter] array $data, string $message): void
    {
        $paths = $schema->findUnmappedAdditions($state, $data);

        if ($paths !== []) {
            throw new LogicException(sprintf($message, static::class, implode(', ', $paths)));
        }
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

/**
 * The names of the actions an `AuditedAction` was made with, in the container that built them.
 */
final class AuditLog
{
    /**
     * @var list<string>
     */
    public private(set) array $names = [];

    public function record(string $name): void
    {
        $this->names[] = $name;
    }
}

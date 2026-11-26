<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Actions\Action;

/**
 * An `Action` whose constructor takes a service; the `decorated_components` environment decorates `Action` with it.
 */
final class AuditedAction extends Action
{
    public function __construct(
        private readonly AuditLog $audit,
    ) {
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->audit->record($this->getName());
    }
}

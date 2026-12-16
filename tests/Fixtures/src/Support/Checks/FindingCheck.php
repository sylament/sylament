<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;

/**
 * A check that yields the findings it is built with. No autoconfiguration tags it, so no run of the kernel's checks reads it.
 */
final readonly class FindingCheck implements Check
{
    /**
     * @param list<Finding> $findings
     */
    public function __construct(
        private array $findings,
    ) {}

    public function getSubject(): string
    {
        return 'findings';
    }

    public function check(CheckContext $context): iterable
    {
        yield from $this->findings;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use Sylament\Panels\Checks\PanelCheckContext;
use Sylament\Panels\Checks\RequestAccess;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;

/**
 * A check that reports how the runner's context judges the signin desk's login page, so a test sees what its wiring hands over.
 */
final class SecurityReadingCheck implements Check
{
    public function getSubject(): string
    {
        return 'security';
    }

    public function check(CheckContext $context): iterable
    {
        $access = PanelCheckContext::of($context)->getRequestAccess('GET', '/signin-desk/login');

        return [new Finding(Severity::Note, $access instanceof RequestAccess ? sprintf('%s: %s', $access->firewall ?? 'no firewall', $access->describe()) : 'no security', '')];
    }
}

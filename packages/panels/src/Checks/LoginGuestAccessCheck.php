<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;

/**
 * @internal
 */
class LoginGuestAccessCheck implements Check
{
    public function getSubject(): string
    {
        return 'login() access';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        foreach ($context->getPanels() as $id => $panel) {
            if (! $panel->hasLogin()) {
                continue;
            }

            $loginPath = $context->getLoginPath($panel);
            $access = $context->getRequestAccess('GET', $loginPath, $panel->getDomains()[0] ?? null);

            if (! $access instanceof RequestAccess || $access->isOpenToGuests() !== false) {
                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf('The login page of panel "%s", %s, asks a guest for %s, so the firewall redirects a guest who opens it to the login page again, and nobody can sign in.', $id, $loginPath, $access->describe()),
                sprintf('Add an access_control rule for the login page ahead of the rule that gates the panel: { path: ^%s(?:/|$), roles: PUBLIC_ACCESS }.', str_replace('\\-', '-', preg_quote($loginPath, '#'))),
            );
        }
    }
}

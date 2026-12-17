<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Panels\Panel;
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

        if (! $context->hasSecurity()) {
            return;
        }

        foreach ($context->getPanels() as $id => $panel) {
            if (! $panel->hasLogin()) {
                continue;
            }

            foreach ($context->getPanelRoutes($panel, 'auth.login') as $route) {
                $url = $context->getProbeUrl($route);

                if ($url === null) {
                    continue;
                }

                yield from $this->checkLoginPage($context, $panel, $id, $url['path'], $url['host']);
            }
        }
    }

    /**
     * @return iterable<Finding>
     */
    private function checkLoginPage(PanelCheckContext $context, Panel $panel, string $id, string $loginPath, ?string $host): iterable
    {
        $access = $context->getRequestAccess('GET', $loginPath, $host);

        if (! $access instanceof RequestAccess) {
            return;
        }

        $anchored = sprintf('^%s(?:/|$)', str_replace('\\-', '-', preg_quote($loginPath, '#')));

        if ($access->isOpenToGuests() === false) {
            yield new Finding(
                Severity::Error,
                sprintf('The login page of panel "%s", %s, asks a guest for %s, so the firewall redirects a guest who opens it to the login page again, and nobody can sign in.', $id, $loginPath, $access->describe()),
                sprintf('Add an access_control rule for the login page ahead of the rule that gates the panel: { path: %s, roles: PUBLIC_ACCESS }.', $anchored),
            );

            return;
        }

        $sibling = $context->getRequestAccess('GET', $loginPath . 's', $host);

        if (! $access->isPublic() || ! $sibling?->isPublic()) {
            return;
        }

        foreach ($context->getPanelRoutes($panel, 'home') as $route) {
            $home = ($url = $context->getProbeUrl($route)) === null ? null : $context->getRequestAccess('GET', $url['path'], $url['host']);

            if ($home?->isOpenToGuests() === false) {
                yield new Finding(
                    Severity::Warning,
                    sprintf('A PUBLIC_ACCESS rule opens the login page of panel "%s", %s, and would open %s as well, which the rule that gates the panel (%s) would otherwise refuse a guest, so it opens every route of the panel whose path starts with the login page\'s.', $id, $loginPath, $loginPath . 's', $home->describe()),
                    sprintf('Anchor the rule to the login page and what is under it: { path: %s, roles: PUBLIC_ACCESS }.', $anchored),
                );

                return;
            }
        }
    }
}

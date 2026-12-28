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
        return 'guest page access';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        if (! $context->hasSecurity()) {
            return;
        }

        foreach ($context->getPanels() as $id => $panel) {
            $judged = [];

            foreach ($this->getGuestPages($panel) as [$routeName, $subject, $consequence, $prefix]) {
                foreach ($context->getPanelRoutes($panel, $routeName) as $route) {
                    $url = $context->getProbeUrl($route);

                    if ($url === null) {
                        continue;
                    }

                    yield from $this->checkGuestPage($context, $panel, $id, $url['path'], $url['host'], $subject, $consequence, $prefix, $judged);
                }
            }
        }
    }

    /**
     * @return list<array{string, string, string, string|null}> each page a guest opens: its route name, what a message
     *                                                         calls it, what a guest who cannot open it loses, and the
     *                                                         slug its path ends with below the prefix one rule covers
     */
    private function getGuestPages(Panel $panel): array
    {
        $pages = [];

        if ($panel->hasLogin()) {
            $pages[] = ['auth.login', 'login page', 'so the firewall redirects a guest who opens it to the login page again, and nobody can sign in', null];
        }

        if ($panel->hasRegistration()) {
            $pages[] = ['auth.register', 'registration page', 'so the firewall sends a guest who opens it to sign in, and nobody can register', null];
        }

        if ($panel->hasPasswordReset()) {
            // The two reset pages share their prefix, and one rule covers both, unless the panel mounts them without one.
            $hasPrefix = $panel->getPasswordResetRoutePrefix() !== '/';
            $pages[] = ['auth.password-reset.request', 'password reset request page', 'so the firewall sends a guest who opens it to sign in, and nobody who forgot a password can ask for a link', $hasPrefix ? $panel->getRequestPasswordResetRouteSlug() : null];
            $pages[] = ['auth.password-reset.reset', 'password reset page', 'so the firewall sends a guest who opens it to sign in, and no reset link can be used', $hasPrefix ? $panel->getResetPasswordRouteSlug() : null];
        }

        return $pages;
    }

    /**
     * @param array<string, true> $judged the paths already warned about, so two pages under one prefix warn once
     *
     * @return iterable<Finding>
     */
    private function checkGuestPage(PanelCheckContext $context, Panel $panel, string $id, string $path, ?string $host, string $subject, string $consequence, ?string $slug, array &$judged): iterable
    {
        $access = $context->getRequestAccess('GET', $path, $host);

        if (! $access instanceof RequestAccess) {
            return;
        }

        $covered = $slug !== null && $slug !== '/' && str_ends_with($path, $slug) ? mb_substr($path, 0, -mb_strlen($slug)) : $path;
        $anchored = sprintf('^%s(?:/|$)', str_replace('\\-', '-', preg_quote($covered, '#')));

        if ($access->isOpenToGuests() === false) {
            yield new Finding(
                Severity::Error,
                sprintf('The %s of panel "%s", %s, asks a guest for %s, %s.', $subject, $id, $path, $access->describe(), $consequence),
                sprintf('Add an access_control rule for the %s ahead of the rule that gates the panel: { path: %s, roles: PUBLIC_ACCESS }.', $subject, $anchored),
            );

            return;
        }

        $sibling = $context->getRequestAccess('GET', $covered . 's', $host);

        if (isset($judged[$host . $covered]) || ! $access->isPublic() || ! $sibling?->isPublic()) {
            return;
        }

        foreach ($context->getPanelRoutes($panel, 'home') as $route) {
            $home = ($url = $context->getProbeUrl($route)) === null ? null : $context->getRequestAccess('GET', $url['path'], $url['host']);

            if ($home?->isOpenToGuests() === false) {
                $judged[$host . $covered] = true;

                yield new Finding(
                    Severity::Warning,
                    sprintf('A PUBLIC_ACCESS rule opens the %s of panel "%s", %s, and would open %s as well, which the rule that gates the panel (%s) would otherwise refuse a guest, so it opens every route of the panel whose path starts with %s.', $subject, $id, $path, $covered . 's', $home->describe(), $covered),
                    sprintf('Anchor the rule to %s and what is under it: { path: %s, roles: PUBLIC_ACCESS }.', $covered, $anchored),
                );

                return;
            }
        }
    }
}

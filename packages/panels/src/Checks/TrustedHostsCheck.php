<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Panels\Panel;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Symfony\Component\Routing\Route;

/**
 * @internal
 */
class TrustedHostsCheck implements Check
{
    public function getSubject(): string
    {
        return 'account email links';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        foreach ($context->getPanels() as $id => $panel) {
            if (! $panel->hasPasswordReset() && ! $panel->hasEmailVerification() && ! $panel->hasEmailChangeVerification()) {
                continue;
            }

            if ($panel->getDomains() !== [] || $context->hasTrustedHosts() || $this->hasLiteralLinkHosts($context, $panel)) {
                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf('Panel "%s" emails links built on the Host header of the request that asks for them, and answers every host: a request under a forged Host puts another server\'s address into a genuine email, and whoever opens that link hands it over, which for a password reset is the account.', $id),
                'Set framework.trusted_hosts in config/packages/framework.yaml to the hosts the application answers, or give the panel a domain().',
            );
        }
    }

    /**
     * Whether every route an emailed link of the panel is built from names a host of its own, as an import's `host:` gives
     * it, which the router writes into the link whatever Host the request carries. A host with a placeholder takes the
     * request's value, so it does not count.
     */
    private function hasLiteralLinkHosts(PanelCheckContext $context, Panel $panel): bool
    {
        $names = [
            ...$panel->hasPasswordReset() ? ['auth.password-reset.reset'] : [],
            ...$panel->hasEmailVerification() ? ['auth.email-verification.verify'] : [],
            ...$panel->hasEmailChangeVerification() ? ['auth.email-change-verification.verify', 'auth.email-change-verification.block-verification'] : [],
        ];

        return array_all($names, static function (string $name) use ($context, $panel): bool {
            $routes = $context->getPanelRoutes($panel, $name);

            return $routes !== [] && array_all($routes, static fn(Route $route): bool => $route->getHost() !== '' && ! str_contains($route->getHost(), '{'));
        });
    }
}

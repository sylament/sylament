<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Symfony\Component\Routing\Route;

/**
 * @internal
 */
class LiveComponentsRuleCheck implements Check
{
    private const string LIVE_ROUTE = 'ux_live_component';

    private const string UNRULED_PATH = '/sylament-check-probe';

    public function getSubject(): string
    {
        return 'a rule on the live components route';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        if (! $context->hasSecurity() || $context->getPanels() === []) {
            return;
        }

        $route = $context->getRoutes()->get(self::LIVE_ROUTE);
        $path = $route instanceof Route ? $context->getSamplePath($route) : null;

        if (!$route instanceof Route || $path === null) {
            return;
        }

        $live = $context->getRequestAccess('POST', $path);
        $elsewhere = $context->getRequestAccess('POST', self::UNRULED_PATH);

        if (! $live instanceof RequestAccess || ! $elsewhere instanceof RequestAccess || ! $live->isRuled() || $live->equals($elsewhere)) {
            return;
        }

        $prefix = mb_rtrim(mb_strstr($route->getPath(), '{', true) ?: $route->getPath(), '/');

        yield new Finding(
            Severity::Note,
            sprintf("A rule covers UX's live components route, %s/ (%s), and no panel component posts there: every component a panel registers posts under its page's path, so the rule covers only the application's own live components.", $prefix, $live->describe()),
            "Nothing to fix when the rule is meant for the application's own components. To put one of them under its page's rule, give it #[AsLiveComponent(route: SylamentPanelsBundle::LIVE_ROUTE)].",
        );
    }
}

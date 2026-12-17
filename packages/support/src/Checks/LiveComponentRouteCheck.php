<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

use Symfony\Component\Routing\Route;

/**
 * @internal
 */
class LiveComponentRouteCheck implements Check
{
    public function getSubject(): string
    {
        return 'ux_live_component';
    }

    public function check(CheckContext $context): iterable
    {
        if ($context->getRoutes()->get('ux_live_component') instanceof Route) {
            return;
        }

        yield new Finding(
            Severity::Error,
            "No ux_live_component route is loaded, so no live component of the application's own that keeps UX's route, the host of a form, an action or a table among them, can make a live request.",
            "Install UX LiveComponent's recipe, which creates config/routes/ux_live_component.yaml: `composer recipes:install symfony/ux-live-component --force` rewrites every file the recipe owns, so review `git diff` afterwards and restore your own changes. Without Flex, create that file by hand: a `live_component:` key holding `resource: '@LiveComponentBundle/config/routes.php'` and `prefix: '/_components'`.",
        );
    }
}

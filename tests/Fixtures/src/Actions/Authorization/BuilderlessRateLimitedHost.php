<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\Authorization;

use Sylament\Actions\RateLimiting\ActionRateLimiter;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * `RateLimitedHost` handed a rate limiter with no `RateLimiterBuilder`, as a kernel without `symfony/rate-limiter`, or
 * with `framework.rate_limiter: false`, hands every host; the root suite's kernel and the docs kernel both have one.
 */
#[AsLiveComponent(name: 'Actions:BuilderlessRateLimitedHost', template: '@Fixtures/actions/MountedActionsHost.html.twig')]
class BuilderlessRateLimitedHost extends RateLimitedHost
{
    #[Required]
    public function setActionRateLimiter(ActionRateLimiter $actionRateLimiter): void
    {
        $this->actionRateLimiter = new ActionRateLimiter(null, new RequestStack(), null);
    }
}

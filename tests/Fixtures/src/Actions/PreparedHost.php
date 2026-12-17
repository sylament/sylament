<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Prints who prepared its mount data: {@see PreparedHostMountPreparer} names itself there for the tester.
 */
#[AsLiveComponent(name: 'Actions:PreparedHost', template: '@Fixtures/actions/PreparedHost.html.twig')]
class PreparedHost
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $preparedBy = 'nobody';
}

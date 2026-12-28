<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Panels\Twig\Components\GlobalSearch;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An application's own global search, under a name of its own.
 */
#[AsLiveComponent(
    name: 'Panels:MembersSearch',
    template: '@SylamentPanels/components/GlobalSearch/index.html.twig',
    route: SylamentPanelsBundle::LIVE_ROUTE,
)]
final class MembersSearch extends GlobalSearch {}

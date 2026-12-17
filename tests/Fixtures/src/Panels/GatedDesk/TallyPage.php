<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\LiveComponent;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The gated desk's page embedding the {@see TallyCounter}, under the panel-wide rule, `ROLE_ADMIN`.
 */
#[AsLiveComponent]
final class TallyPage extends Page
{
    public function content(Schema $schema): Schema
    {
        return $schema->components([LiveComponent::make(TallyCounter::class)->key('tally')]);
    }
}

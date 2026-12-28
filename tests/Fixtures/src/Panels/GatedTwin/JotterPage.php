<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedTwin;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\LiveComponent;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page the twin alone serves, embedding the {@see Jotter}, so no panel answers its path on another host.
 */
#[AsLiveComponent]
final class JotterPage extends Page
{
    public function content(Schema $schema): Schema
    {
        return $schema->components([LiveComponent::make(Jotter::class)->key('jotter')]);
    }
}

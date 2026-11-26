<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page whose body is one text, `Not booted`, which a panel's boot callback may reconfigure.
 */
#[AsLiveComponent]
final class BootedTextPage extends Page
{
    public function content(Schema $schema): Schema
    {
        return $schema->components([Text::make('Not booted')]);
    }
}

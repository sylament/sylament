<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Sylament\Infolists\Components\Entry;
use Sylament\Schemas\Schema;
use Symfony\Component\DomCrawler\Crawler;

trait InfolistsHelpers
{
    /**
     * The entry as a page without a live host shows it: the only component of a schema given `$record`.
     *
     * @param object|array<string, mixed>|null $record
     */
    protected function renderEntry(Entry $entry, object|array|null $record = null): Crawler
    {
        return $this->renderViewComponent(Schema::make()->record($record)->components([$entry]));
    }
}

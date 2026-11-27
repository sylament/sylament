<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page that hands the document's `<html>` a class of its own.
 */
#[AsLiveComponent]
final class HtmlClassPage extends Page
{
    public function getExtraHtmlAttributes(): array
    {
        return ['class' => 'fixture-root'];
    }
}

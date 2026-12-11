<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Reports extends Page
{
    protected string $template = 'sylament/pages/reports.html.twig';
}

return Reports::class;

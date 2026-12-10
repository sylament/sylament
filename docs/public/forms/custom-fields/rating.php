<?php

declare(strict_types=1);

namespace App\Sylament\Forms\Components;

use Sylament\Forms\Components\Field;

class Rating extends Field
{
    protected string $template = 'sylament/forms/components/rating.html.twig';
}

return Rating::class;

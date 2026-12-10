<?php

declare(strict_types=1);

use Sylament\Forms\Components\ViewField;

return ViewField::make('rating')
    ->template('sylament/forms/components/range.html.twig')
    ->templateData(['max' => 10]);

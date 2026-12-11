<?php

declare(strict_types=1);

use Sylament\Tables\Table;

use function Sylament\Support\template;

return fn(Table $table): Table => $table
    ->content(template('post/cards.html.twig'));

<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Table;
use Symfony\Component\Validator\Constraints\Length;

return fn(Table $table): Table => $table
    ->columns([
        TextInputColumn::make('title')
            ->constraint(new Length(min: 3))
            ->validationMessages([
                Length::class => [
                    'minMessage' => 'Use at least {{ limit }} characters.',
                ],
            ]),
    ]);

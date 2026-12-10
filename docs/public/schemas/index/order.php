<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Fieldset;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Components\Text;

return Tabs::make('Order')
    ->tabs([
        Tab::make('Details')
            ->components([
                Section::make('Customer')
                    ->description('Who placed the order.')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->required(),
                        TextInput::make('email')
                            ->required(),
                    ]),
                Fieldset::make('Shipping address')
                    ->components([
                        TextInput::make('street'),
                        TextInput::make('city'),
                    ]),
            ]),
        Tab::make('Notes')
            ->components([
                Text::make('Only your team sees these notes.'),
                Textarea::make('notes'),
            ]),
    ]);

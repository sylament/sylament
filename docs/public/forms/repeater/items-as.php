<?php

declare(strict_types=1);

namespace App\Model;

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

class Link
{
    public function __construct(
        public readonly string $title = '',
        public readonly string $url = '',
    ) {}
}

return Repeater::make('links')
    ->itemsAs(Link::class)
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);

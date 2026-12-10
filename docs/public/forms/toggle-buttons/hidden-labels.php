<?php

declare(strict_types=1);

use Sylament\Forms\Components\ToggleButtons;

return ToggleButtons::make('layout')
    ->options([
        'article' => 'Article',
        'gallery' => 'Gallery',
        'video' => 'Video',
    ])
    ->icons([
        'article' => 'heroicons:document-text',
        'gallery' => 'heroicons:photo',
        'video' => 'heroicons:film',
    ])
    ->hiddenButtonLabels();

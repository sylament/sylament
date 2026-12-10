<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;

return FileUpload::make('gallery')
    ->multiple()
    ->image()
    ->panelLayout('grid');

<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;

return FileUpload::make('contract')
    ->openable()
    ->downloadable();

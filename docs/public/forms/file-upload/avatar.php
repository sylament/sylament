<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;
use Sylament\Support\Enums\Alignment;

return FileUpload::make('avatar')
    ->avatar()
    ->alignment(Alignment::Center);

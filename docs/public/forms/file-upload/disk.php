<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;

return FileUpload::make('cover')
    ->disk('public.storage')
    ->directory('post-covers');

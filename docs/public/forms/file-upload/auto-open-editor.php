<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;

return FileUpload::make('banner')
    ->image()
    ->imageAspectRatio('16:9')
    ->automaticallyOpenImageEditorForAspectRatio();

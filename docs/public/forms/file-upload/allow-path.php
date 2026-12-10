<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;

return FileUpload::make('contract')
    ->preventFilePathTampering(
        allowFilePathUsing: fn(string $file): bool => str_starts_with(
            $file,
            'shared/',
        ),
    );

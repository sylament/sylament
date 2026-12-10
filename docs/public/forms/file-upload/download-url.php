<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;

return FileUpload::make('contract')
    ->downloadable()
    ->getDownloadableFileUrlUsing(
        fn(string $file): string => '/contracts/' . $file . '/download',
    );

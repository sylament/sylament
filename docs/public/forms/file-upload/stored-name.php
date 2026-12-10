<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;
use Sylament\Forms\Uploads\TemporaryUploadedFile;

return FileUpload::make('invoice')
    ->getUploadedFileNameForStorageUsing(
        fn(TemporaryUploadedFile $file): string => sprintf(
            'invoice-%s.%s',
            uniqid(),
            $file->getClientOriginalExtension(),
        ),
    );

<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;
use Sylament\Forms\Uploads\TemporaryUploadedFile;

return FileUpload::make('receipt')
    ->saveUploadedFileUsing(
        function (FileUpload $component, TemporaryUploadedFile $file): string {
            $path = sprintf(
                'receipts/%s.%s',
                bin2hex(random_bytes(8)),
                $file->getClientOriginalExtension(),
            );

            $component->getDisk()->writeStream($path, $file->readStream());

            return $path;
        },
    );

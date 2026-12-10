<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;
use Sylament\Forms\Uploads\TemporaryUploadedFile;

return FileUpload::make('gallery')
    ->multiple()
    ->reorderable()
    ->deleteUploadedFileUsing(
        function (
            FileUpload $component,
            string|TemporaryUploadedFile $file,
        ): void {
            if (is_string($file)) {
                $component->getDisk()->delete($file);
            }
        },
    );

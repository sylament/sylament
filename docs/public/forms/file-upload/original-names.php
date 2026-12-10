<?php

declare(strict_types=1);

use Sylament\Forms\Components\FileUpload;

return FileUpload::make('attachments')
    ->multiple()
    ->storeFileNamesIn('attachment_names');

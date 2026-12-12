<?php

declare(strict_types=1);

namespace App\Action;

use Sylament\Actions\Action;

final class PublishPostAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'publishPost';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Publish');
    }
}

return PublishPostAction::class;

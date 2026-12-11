<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Contact\ContactInbox;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\Textarea;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
class PostFeedback implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    public function __construct(
        private readonly ContactInbox $inbox,
    ) {}

    public function schemas(): array
    {
        return [];
    }

    public function reportAction(): Action
    {
        return Action::make('report')
            ->schema([
                Textarea::make('message'),
            ])
            ->action(function (array $data): void {
                $this->inbox->receive([
                    'message' => $data['message'],
                ]);
            });
    }
}

return PostFeedback::class;

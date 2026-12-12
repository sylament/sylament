<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Actions\Action;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent]
final class Feedback extends Page
{
    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function mount(): void
    {
        $this->getSchema('content')->fill();
    }

    public function schemas(): array
    {
        return ['content'];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('email')
                    ->email()
                    ->required(),
                Textarea::make('message')
                    ->required(),
            ]);
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('send')
                ->action(function (): void {
                    $this->getSchema('content')->getState();
                })
                ->successNotificationTitle('Feedback sent'),
        ];
    }
}

return Feedback::class;

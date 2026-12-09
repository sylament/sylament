<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Settings\SiteSettings;
use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent]
final class Settings extends Page
{
    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function __construct(
        private readonly SiteSettings $settings,
    ) {}

    public function mount(): void
    {
        $this->getSchema('content')->fill();
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('site_name')
                    ->required(),
                TextInput::make('support_email')
                    ->email()
                    ->required(),
            ]);
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->action(function (): void {
                    $this->settings->save($this->getSchema('content')->getState());

                    Notification::make()
                        ->title('Settings saved')
                        ->success()
                        ->send();
                }),
        ];
    }
}

return Settings::class;

<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Settings\SiteSettings;
use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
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
        $this->getSchema('content')->fill($this->settings->values());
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
                TextInput::make('site_name')
                    ->required(),
                TextInput::make('support_email'),
            ]);
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->action(function (): void {
                    $state = $this->getSchema('content')->getState();
                    $this->settings->save($state);
                })
                ->successNotificationTitle('Settings saved'),
        ];
    }
}

return Settings::class;

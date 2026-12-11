<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Settings\SiteSettings;
use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Pages\Concerns\HasUnsavedDataChangesAlert;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent]
final class Branding extends Page
{
    use HasUnsavedDataChangesAlert;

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
        $this->rememberData();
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
                TextInput::make('tagline'),
                TextInput::make('footer_text'),
            ]);
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->action(function (): void {
                    $state = $this->getSchema('content')->getState();
                    $this->settings->save($state);
                    $this->rememberData();
                })
                ->successNotificationTitle('Branding saved'),
        ];
    }
}

return Branding::class;

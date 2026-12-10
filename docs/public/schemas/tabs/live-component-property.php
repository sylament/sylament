<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class AccountTabs implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    #[LiveProp(writable: true)]
    public string $activeTab = 'profile';

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function mount(): void
    {
        $this->getSchema('form')->fill();
    }

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Account settings')
                    ->liveComponentProperty('activeTab')
                    ->tabs([
                        'profile' => Tab::make('Profile')
                            ->components([
                                TextInput::make('display_name'),
                            ]),
                        'security' => Tab::make('Security')
                            ->components([
                                TextInput::make('recovery_email'),
                            ]),
                    ]),
            ]);
    }
}

return AccountTabs::class;

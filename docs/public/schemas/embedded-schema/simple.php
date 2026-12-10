<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\EmbeddedSchema;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class CheckoutContact implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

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
        return ['page', 'form'];
    }

    public function page(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact details')
                ->components([
                    EmbeddedSchema::make('form'),
                ]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('name'),
                TextInput::make('email'),
            ]);
    }
}

return CheckoutContact::class;

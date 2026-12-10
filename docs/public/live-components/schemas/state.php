<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class BillingForm implements InteractsWithSchemas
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
        $this->getSchema('billing')->fill();
        $this->getSchema('shipping')->fill();
    }

    public function schemas(): array
    {
        return ['billing', 'shipping'];
    }

    public function billing(Schema $schema): Schema
    {
        return $schema
            ->statePath('data.billing')
            ->components([
                TextInput::make('company'),
                TextInput::make('vat_id'),
            ]);
    }

    public function shipping(Schema $schema): Schema
    {
        return $schema
            ->statePath('data.shipping')
            ->components([
                TextInput::make('street'),
                TextInput::make('city'),
            ]);
    }
}

return BillingForm::class;

<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Delivery\CourierNetwork;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Support\Exceptions\Halt;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class CheckoutForm implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function __construct(
        private readonly CourierNetwork $couriers,
    ) {}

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
                Wizard::make([
                    Step::make('Address')
                        ->components([
                            TextInput::make('street')
                                ->required(),
                            TextInput::make('city')
                                ->required(),
                        ])
                        ->afterValidation(function (Get $get): void {
                            $city = $get->string('city');

                            if (!$this->couriers->delivers($city)) {
                                throw new Halt();
                            }
                        }),
                    Step::make('Review')
                        ->components([
                            Textarea::make('notes'),
                        ]),
                ]),
            ]);
    }
}

return CheckoutForm::class;

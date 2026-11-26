<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A repeater of two items whose field labels itself by the position its closure is
 * handed as `$parentRepeaterItemIndex`, beside a field outside any repeater doing the same.
 */
#[AsLiveComponent(name: 'Schemas:InjectedRepeaterForm', template: '@Fixtures/schemas/InjectedRepeaterForm.html.twig')]
class InjectedRepeaterForm implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [
        'members' => [
            'ada' => ['name' => 'Ada'],
            'grace' => ['name' => 'Grace'],
        ],
    ];

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Repeater::make('members')->reorderable(false)->components([
                    TextInput::make('name')->label(static fn (int $parentRepeaterItemIndex): string => "Item {$parentRepeaterItemIndex}"),
                ]),
                TextInput::make('team')->label(static fn (int $parentRepeaterItemIndex): string => "Outside {$parentRepeaterItemIndex}"),
            ]);
    }
}

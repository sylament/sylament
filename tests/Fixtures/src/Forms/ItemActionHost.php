<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Forms;

use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A repeater `rows` whose items' `label` carries the suffix action `generate`, its modal
 * headed by the value of the item it was opened on.
 */
#[AsLiveComponent(name: 'Forms:ItemActionHost', template: '@Fixtures/forms/ItemActionHost.html.twig')]
class ItemActionHost implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Repeater::make('rows')->components([
                    TextInput::make('label')->suffixAction(
                        Action::make('generate')->modalHeading(static fn(mixed $state): string => is_string($state) ? "Item {$state}" : 'No item'),
                    ),
                ]),
            ]);
    }
}

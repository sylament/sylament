<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * An edit form whose `names` action, a header action of its section, titles its confirmation modal with
 * the names its closure is handed: `$mountedActions`, and the form's operation as
 * `$operation`, `$context` and `$schemaOperation`; with `grouped` set it holds a group
 * instead, which labels its trigger with the three operation names.
 */
#[AsLiveComponent(name: 'Actions:InjectedNamesForm', template: '@Fixtures/actions/InjectedNamesForm.html.twig')]
class InjectedNamesForm implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    #[LiveProp]
    public bool $grouped = false;

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->operation('edit')
            ->statePath('data')
            ->components([
                Section::make('Notes')
                    ->headerActions($this->grouped ? [$this->group()] : [
                        Action::make('names')
                            ->requiresConfirmation()
                            ->modalHeading(static function (array $mountedActions, string $operation, string $context, string $schemaOperation): string {
                                $names = implode(',', array_map(static fn (mixed $mounted): string => $mounted instanceof Action ? $mounted->getName() : get_debug_type($mounted), $mountedActions));

                                return "Mounted {$names}; operation {$operation}, context {$context}, schema {$schemaOperation}";
                            }),
                    ])
                    ->components([TextInput::make('title')]),
            ]);
    }

    private function group(): ActionGroup
    {
        return ActionGroup::make([Action::make('copy')])
            ->button()
            ->label(static fn (string $operation, string $context, string $schemaOperation): string => "More: operation {$operation}, context {$context}, schema {$schemaOperation}");
    }
}

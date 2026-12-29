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
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A repeater `rows` whose items' `label` carries the hint action `record`, which records
 * in the request's {@see HookLog} the value of the item it ran on. The items share one
 * action object: the field holds it, or with `fromClosure` a closure returns it.
 */
#[AsLiveComponent(name: 'Forms:RepeatedHintActionForm', template: '@Fixtures/forms/RepeatedHintActionForm.html.twig')]
class RepeatedHintActionForm implements InteractsWithActions, InteractsWithSchemas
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
    public bool $fromClosure = false;

    private HookLog $hookLog;

    #[Required]
    public function setHookLog(HookLog $hookLog): void
    {
        $this->hookLog = $hookLog;
    }

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        $action = Action::make('record')->requiresConfirmation()->action(function (mixed $state): void {
            $this->hookLog->record(is_string($state) ? $state : get_debug_type($state));
        });

        return $schema
            ->statePath('data')
            ->components([
                Repeater::make('rows')->components([
                    TextInput::make('label')->hintAction($this->fromClosure ? static fn(): Action => $action : $action),
                ]),
            ]);
    }
}

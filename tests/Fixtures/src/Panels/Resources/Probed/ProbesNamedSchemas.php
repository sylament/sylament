<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Probed;

use Sylament\Actions\Action;
use Sylament\Schemas\Components\Actions;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Schemas\ExposedMethodField;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * A `form()` and an `infolist()` whose every action and exposed method records its run in the request's
 * {@see HookLog}: a button, a button that asks for confirmation and an exposed field in the form, a button and an
 * exposed field in the infolist.
 */
trait ProbesNamedSchemas
{
    // The field's state in a schema built by name, which names no state path of its own.
    public ?string $probe = null;

    private HookLog $probeHookLog;

    #[Required]
    public function setProbeHookLog(HookLog $hookLog): void
    {
        $this->probeHookLog = $hookLog;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Actions::make([
                $this->getProbeAction('publish'),
                $this->getProbeAction('purge')->requiresConfirmation(),
            ])->key('buttons'),
            ExposedMethodField::make('probe'),
        ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Actions::make([$this->getProbeAction('inspect')])->key('inspectors'),
            ExposedMethodField::make('probe'),
        ]);
    }

    private function getProbeAction(string $name): Action
    {
        return Action::make($name)->action(function () use ($name): void {
            $this->probeHookLog->record($name);
        });
    }
}

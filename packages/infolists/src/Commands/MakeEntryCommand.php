<?php

declare(strict_types=1);

namespace Sylament\Infolists\Commands;

use Sylament\Support\Commands\MakeViewComponentCommand;

/**
 * @internal
 */
class MakeEntryCommand extends MakeViewComponentCommand
{
    public static function getCommandName(): string
    {
        return 'make:sylament-entry';
    }

    public static function getCommandDescription(): string
    {
        return 'Create an infolist entry class and its template';
    }

    protected function getComponentNamespace(): string
    {
        return 'Sylament\\Infolists\\Components';
    }

    protected function getComponentKind(): string
    {
        return 'infolist entry';
    }

    protected function getNameExample(): string
    {
        return 'StatusSwitcherEntry';
    }

    protected function getClassStubPath(): string
    {
        return dirname(__DIR__, 2) . '/stubs/Entry.stub';
    }

    protected function getTemplateStubPath(): string
    {
        return dirname(__DIR__, 2) . '/stubs/EntryTemplate.stub';
    }

    protected function getNextSteps(string $class, string $template): array
    {
        return [
            "Add {$class}::make('<property>') to an infolist's components, then shape what it shows in {$template}.",
        ];
    }
}

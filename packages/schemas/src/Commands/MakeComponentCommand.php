<?php

declare(strict_types=1);

namespace Sylament\Schemas\Commands;

use Sylament\Support\Commands\MakeViewComponentCommand;

/**
 * @internal
 */
class MakeComponentCommand extends MakeViewComponentCommand
{
    public static function getCommandName(): string
    {
        return 'make:sylament-component';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a schema component class and its template';
    }

    protected function getComponentNamespace(): string
    {
        return 'Sylament\\Schemas\\Components';
    }

    protected function getComponentKind(): string
    {
        return 'schema component';
    }

    protected function getNameExample(): string
    {
        return 'InlineSection';
    }

    protected function getClassStubPath(): string
    {
        return dirname(__DIR__, 2) . '/stubs/Component.stub';
    }

    protected function getTemplateStubPath(): string
    {
        return dirname(__DIR__, 2) . '/stubs/ComponentTemplate.stub';
    }

    protected function getNextSteps(string $class, string $template): array
    {
        return [
            "Add {$class}::make()->components([...]) to a schema, then shape its markup in {$template}.",
        ];
    }
}

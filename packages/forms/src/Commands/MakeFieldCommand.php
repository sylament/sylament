<?php

declare(strict_types=1);

namespace Sylament\Forms\Commands;

use Sylament\Support\Commands\MakeViewComponentCommand;

/**
 * @internal
 */
class MakeFieldCommand extends MakeViewComponentCommand
{
    public static function getCommandName(): string
    {
        return 'make:sylament-field';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a form field class and its template';
    }

    protected function getComponentNamespace(): string
    {
        return 'Sylament\\Forms\\Components';
    }

    protected function getComponentKind(): string
    {
        return 'form field';
    }

    protected function getNameExample(): string
    {
        return 'RangeSlider';
    }

    protected function getClassStubPath(): string
    {
        return dirname(__DIR__, 2) . '/stubs/Field.stub';
    }

    protected function getTemplateStubPath(): string
    {
        return dirname(__DIR__, 2) . '/stubs/FieldTemplate.stub';
    }

    protected function getNextSteps(string $class, string $template): array
    {
        return [
            "Add {$class}::make('<property>') to a form schema, then shape its input in {$template}.",
        ];
    }
}

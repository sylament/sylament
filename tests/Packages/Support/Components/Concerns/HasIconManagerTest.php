<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput\Actions\CopyAction;

it('refuses to resolve an icon on a component built with new after boot, naming the setter the container never called', function (): void {
    expect(fn (): CopyAction => new CopyAction()->configure())
        ->toThrow(LogicException::class, 'The [Sylament\Forms\Components\TextInput\Actions\CopyAction] was built without the container, so setIconManager() never ran and it cannot resolve the icon alias "components.text-input.actions.copy"');
});

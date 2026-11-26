<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;

it('refuses to name a panel for a host built without the container', function (): void {
    expect(fn (): ?string => new NotesPage()->getPanelId())->toThrow(LogicException::class, '[' . NotesPage::class . '] was built without the container, so it knows no panel');
});

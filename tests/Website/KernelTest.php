<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/kernel', []);
});

afterEach(function (): void {
    DocsKernel::restore();
});

describe('without SecurityBundle', function (): void {
    it("refuses currentPassword(), whose validator it never registers", function (): void {
        $this::getContainer();

        expect(fn(): array => TextInput::make('current')->password()->currentPassword()->getValidationConstraints())
            ->toThrow(LogicException::class, 'symfony/security-bundle');
    });
});

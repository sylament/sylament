<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\ToggleColumn;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Security\Core\Authorization\AccessDecision;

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

    it('authorizes an action by a bool or a closure, and refuses an ability it has no checker to ask', function (): void {
        $this::getContainer();

        expect($this->renderViewComponent(Action::make('publish')->authorize(true)))->toContainElement('button:not([disabled])', 'Publish')
            ->and($this->renderViewComponent(Action::make('archive')->authorize(static fn(): bool => true)))->toContainElement('button:not([disabled])', 'Archive')
            ->and(fn(): bool => Action::make('publish')->authorize('publish')->isAuthorized())
            ->toThrow(LogicException::class, 'symfony/security-bundle')
            ->and(Action::make('archive')->authorizeIndividualRecords(static fn(): bool => true)->getIndividualRecordAuthorizationResponse(new stdClass())->isGranted)->toBeTrue()
            ->and(fn(): AccessDecision => Action::make('delete')->authorizeIndividualRecords('delete')->getIndividualRecordAuthorizationResponse(new stdClass()))
            ->toThrow(LogicException::class, 'symfony/security-bundle');
    });

    it('authorizes an editable column by a bool or a closure, and refuses an ability it has no checker to ask', function (): void {
        $this::getContainer();
        $record = new stdClass();

        expect(ToggleColumn::make('featured')->authorize(true)->record($record)->isAuthorized())->toBeTrue()
            ->and(ToggleColumn::make('featured')->authorize(static fn(): bool => false)->record($record)->isAuthorized())->toBeFalse()
            ->and(fn(): bool => ToggleColumn::make('featured')->authorize('update')->record($record)->isDisabled())
            ->toThrow(LogicException::class, 'symfony/security-bundle');
    });
});

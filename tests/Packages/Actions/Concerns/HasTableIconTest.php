<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('shows its table icon only in a table, and only when it has no icon of its own', function (): void {
    $table = Table::make(new class implements InteractsWithTable {
        use HasTable;
    });

    expect($this->renderViewComponent(Action::make('save')->tableIcon('support:heart')->table($table)))->toContainElement(SupportSelectors::BUTTON, 'HeartSave')
        ->and($this->renderViewComponent(Action::make('save')->tableIcon('support:heart')))->toContainElement(SupportSelectors::BUTTON, 'Save')
        ->and($this->renderViewComponent(Action::make('save')->icon('support:star')->tableIcon('support:heart')->table($table)))->toContainElement(SupportSelectors::BUTTON, 'StarSave');
});

it('reports whether a table icon was set, evaluating a closure for it', function (): void {
    $action = Action::make('save');

    expect($action->hasTableIcon())->toBeFalse()
        ->and($action->getTableIcon())->toBeNull()
        ->and($action->tableIcon(static fn(): string => 'support:heart')->hasTableIcon())->toBeTrue()
        ->and($action->getTableIcon())->toBe('support:heart');
});

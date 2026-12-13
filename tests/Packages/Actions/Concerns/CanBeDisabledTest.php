<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('renders a disabled trigger when disabled or hidden', function (Closure $action): void {
    expect($this->renderViewComponent($action()))->toContainElement('button[disabled][aria-disabled="true"]' . SupportSelectors::DISABLED, 'Save')
        ->and($this->renderViewComponent(Action::make('save')))->toContainElement('button:not([disabled])', 'Save');
})->with([
    'disabled' => [fn(): Action => Action::make('save')->disabled()],
    'hidden' => [fn(): Action => Action::make('save')->hidden()],
]);

it('renders a disabled url action as a link without its href, in every look', function (Closure $look): void {
    expect($this->renderViewComponent($look(Action::make('open')->label('Open')->url('/posts/1')->disabled())))
        ->toContainElement('a[aria-disabled="true"]:not([href]):not([tabindex])' . SupportSelectors::DISABLED);
})->with([
    'a button' => [fn(Action $action): Action => $action->button()],
    'a link' => [fn(Action $action): Action => $action->link()],
    'an icon button' => [fn(Action $action): Action => $action->iconButton()->icon('heroicons:check')],
    'a badge' => [fn(Action $action): Action => $action->badge()],
]);

<?php

declare(strict_types=1);

use Sylament\Panels\Panel;
use Sylament\Support\Enums\Width;

it('runs a panel configureUsing() closure after the id is set', function (): void {
    $panel = Panel::configureUsing(
        fn (Panel $panel): ?Panel => $panel->getId() === 'panel-configured' ? $panel->maxContentWidth(Width::Full) : null,
        during: fn (): Panel => Panel::make()->id('panel-configured'),
    );

    expect($panel->getMaxContentWidth())->toBe(Width::Full);
});

it('runs boot callbacks in order with the panel, and ignores a null one', function (): void {
    $calls = [];
    $panel = Panel::make()->id('panel-booted')
        ->bootUsing(function (Panel $panel) use (&$calls): void {
            $calls[] = ['first', $panel];
        })
        ->bootUsing(null)
        ->bootUsing(function (Panel $panel) use (&$calls): void {
            $calls[] = ['second', $panel];
        });

    $panel->boot();

    expect($calls)->toBe([['first', $panel], ['second', $panel]]);
});

<?php

declare(strict_types=1);

use Sylament\Panels\Panel;

it('runs a panel configureUsing() closure after the id is set', function (): void {
    $seen = null;

    Panel::configureUsing(
        function (Panel $panel) use (&$seen): void {
            $seen = $panel->getId();
        },
        during: fn (): Panel => Panel::make()->id('panel-configured'),
    );

    expect($seen)->toBe('panel-configured');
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

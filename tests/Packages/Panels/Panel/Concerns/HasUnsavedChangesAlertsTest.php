<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Selectors;

it("guards the action changes of a page in a panel that turns the alerts on, a page that composes no data alert guarding no data, and nothing in a panel that leaves them off", function (): void {
    $guarded = $this->visit('/simple-knobs/notes-page');
    $unguarded = $this->visit('/simple-shapes/notes-page');

    expect($this->unsavedChangesGuard($guarded->filter(Selectors::PAGE)))->toBe(['savedHash' => '', 'dataModel' => '', 'guardActions' => 'true'])
        ->and($guarded->filter(Selectors::PAGE)->attr('data-controller'))->toBe('live')
        ->and($unguarded->filter(Selectors::PAGE))->toHaveCount(1)
        ->and($this->unsavedChangesGuard($unguarded))->toBeNull();
});

it("tells the guard of a page and of a simple page whether the panel navigates with Turbo Drive, and what to ask before it leaves", function (): void {
    $arm = fn (string $uri, string $root): array => [
        $this->visit($uri)->filter($root . ' ' . Selectors::UNSAVED_CHANGES_GUARD)->attr('data-sylament--panels--unsaved-changes-spa-value'),
        $this->visit($uri)->filter($root . ' ' . Selectors::UNSAVED_CHANGES_GUARD)->attr('data-sylament--panels--unsaved-changes-message-value'),
    ];
    $message = 'You have unsaved changes. Are you sure you want to leave this page?';

    expect($arm('/spa/notes-page', Selectors::PAGE))->toBe(['true', $message])
        ->and($arm('/spa/card-simple-page', Selectors::SIMPLE_PAGE))->toBe(['true', $message])
        ->and($arm('/simple-knobs/notes-page', Selectors::PAGE))->toBe(['false', $message])
        ->and($arm('/simple-knobs/card-simple-page', Selectors::SIMPLE_PAGE))->toBe(['false', $message]);
});

<?php

declare(strict_types=1);

use Sylament\Panels\CurrentPanel;
use Symfony\Component\HttpFoundation\Request;

it("answers the panel the request's _sylament_panel names, and none outside a request or for a request without it", function (): void {
    $current = $this::getContainer()->get(CurrentPanel::class);
    $requests = $this::getContainer()->get('request_stack');

    $outside = $current->get();
    $requests->push(new Request());
    $without = $current->get();
    $requests->pop();
    $requests->push(new Request(attributes: ['_sylament_panel' => 'admin']));

    expect($outside)->toBeNull()
        ->and($without)->toBeNull()
        ->and($current->get()?->getId())->toBe('admin');
});

it('reads the panel from the main request in a sub-request', function (): void {
    $current = $this::getContainer()->get(CurrentPanel::class);
    $requests = $this::getContainer()->get('request_stack');

    $requests->push(new Request(attributes: ['_sylament_panel' => 'admin']));
    $requests->push(new Request());

    $fallback = $current->get();
    $requests->push(new Request(attributes: ['_sylament_panel' => 'pages']));

    expect($fallback?->getId())->toBe('admin')
        ->and($current->get()?->getId())->toBe('pages');
});

it('refuses a request naming a panel no provider registers', function (): void {
    $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'missing']));

    expect(fn (): mixed => $this::getContainer()->get(CurrentPanel::class)->get())
        ->toThrow(LogicException::class, 'The request carries panel "missing" but no such panel is registered.');
});

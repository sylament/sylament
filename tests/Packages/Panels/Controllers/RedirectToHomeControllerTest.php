<?php

declare(strict_types=1);

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

it("redirects a panel's root to its first navigation item when no page sits there", function (): void {
    expect(fn (): mixed => $this->visit('/routing-home'))->toThrow(LogicException::class, '[GET /routing-home] redirected to [/routing-home/notes-page].');
});

it('answers 404 when the only place to redirect to is the home route itself', function (): void {
    expect(fn (): mixed => $this->visit('/routing-empty'))->toThrow(NotFoundHttpException::class, 'Panel "routing-empty" has no page to redirect its home to.');
});

it('answers 404 when the first navigation item has no URL to redirect to', function (): void {
    expect(fn (): mixed => $this->visit('/routing-parent'))->toThrow(NotFoundHttpException::class, 'Panel "routing-parent" has no page to redirect its home to.');
});

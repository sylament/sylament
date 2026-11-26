<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

use Sylament\Support\Twig\ViewManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

/**
 * Registers a render hook from the request path, outside any provider's `renderHooks()`; only the case that pins the
 * refusal requests it.
 */
#[AsController]
final class RegisterRenderHookController
{
    public function __invoke(ViewManager $view): Response
    {
        $view->registerRenderHook('fixture::request', static fn (): string => '<p>request</p>');

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}

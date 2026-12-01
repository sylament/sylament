<?php

declare(strict_types=1);

namespace Sylament\Website\Http;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

/**
 * Answers the Worker's readiness probe.
 */
#[AsController]
final readonly class HealthController
{
    public function __invoke(): Response
    {
        return new Response('ok', Response::HTTP_OK, ['Content-Type' => 'text/plain']);
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Http\Controllers;

use Sylament\Panels\Auth\Http\Responses\Contracts\BlockEmailChangeVerificationResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockEmailChangeVerificationController
{
    public function __construct(
        private readonly BlockEmailChangeVerificationResponse $response,
    ) {}

    public function __invoke(Request $request): Response
    {
        return $this->response->toResponse($request);
    }
}

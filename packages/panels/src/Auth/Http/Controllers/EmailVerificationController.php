<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Http\Controllers;

use Sylament\Panels\Auth\Http\Responses\Contracts\EmailVerificationResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class EmailVerificationController
{
    public function __construct(
        private readonly EmailVerificationResponse $response,
    ) {}

    public function __invoke(Request $request): Response
    {
        return $this->response->toResponse($request);
    }
}

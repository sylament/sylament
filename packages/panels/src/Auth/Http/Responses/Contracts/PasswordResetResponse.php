<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Http\Responses\Contracts;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers where a user lands after setting a new password. An application that decides otherwise aliases this interface
 * to a service of its own.
 */
interface PasswordResetResponse
{
    public function toResponse(Request $request): Response;
}

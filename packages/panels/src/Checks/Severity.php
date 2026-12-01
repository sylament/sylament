<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

/**
 * @internal
 */
enum Severity
{
    case Error;
    case Warning;
    case Note;
}

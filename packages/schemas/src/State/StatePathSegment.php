<?php

declare(strict_types=1);

namespace Sylament\Schemas\State;

/**
 * @internal
 */
final class StatePathSegment
{
    /**
     * Whether a key can stand as one segment of a state path: a dot in it would address another path.
     */
    public static function isSafe(string|int $segment): bool
    {
        return is_int($segment) || preg_match('/\A[\p{L}\p{M}\p{N}_@+=~-]+\z/u', $segment) === 1;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Support\Authorization;

use Symfony\Component\Security\Core\Authorization\AccessDecision;

/**
 * @internal a question no voter had an opinion on, allowed as Filament allows an ability with no policy; it holds the
 * decision Symfony's manager filled, untouched (denied unless the application allows abstentions), or none when no
 * checker was wired
 */
final class AllowedByDefault extends AccessDecision
{
    public bool $isGranted = true;

    public function __construct(
        public readonly ?AccessDecision $decision = null,
    ) {}
}

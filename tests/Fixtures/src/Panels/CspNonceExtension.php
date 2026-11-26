<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * The `csp_nonce()` a CSP bundle such as NelmioSecurityBundle registers, answering a fixed nonce
 * per usage; only the `csp` environment registers it, so every other document renders without one.
 */
#[Exclude]
final class CspNonceExtension extends AbstractExtension
{
    /**
     * @return array<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('csp_nonce', static fn (string $usage): string => "fixture-{$usage}-nonce"),
        ];
    }
}

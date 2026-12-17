<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\AccessMapInterface;

/**
 * The kernel's `access_control` with a test's rules tried first, a first match deciding as in `access_control`: rules of
 * two files cannot merge, so a case that needs a rule the fixture kernel lacks puts it ahead of the kernel's here.
 */
#[Exclude]
final readonly class PrependedAccessMap implements AccessMapInterface
{
    /**
     * @param list<AccessMapInterface> $rules
     */
    public function __construct(
        private array $rules,
        private AccessMapInterface $kernelMap,
    ) {}

    /**
     * @return array{0: array<mixed>|null, 1: string|null}
     */
    public function getPatterns(Request $request): array
    {
        foreach ($this->rules as $rule) {
            $patterns = $rule->getPatterns($request);

            if ($patterns[0] !== null) {
                return $patterns;
            }
        }

        return $this->kernelMap->getPatterns($request);
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Tests\Architecture\Templates\TwigNames;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Extension\AttributeExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

/**
 * Architectural convention test keeping every global Twig function, filter and test a Sylament extension registers
 * under the `sy_` prefix in snake case (`sylament_styles` aside), since the names are promised and an application's
 * own extension may register a bare `attrs` or `grid`; the reasoning is in docs/internals/stability.md.
 */

it('registers every global Twig function, filter and test under the sy_ prefix', function (): void {
    /** @var Environment $twig */
    $twig = $this::getContainer()->get('twig');

    $names = TwigNames::registeredBySylament($twig->getExtensions());

    expect($names)->not->toBe([])
        ->and(TwigNames::unprefixed($names))->toBe([]);
});

it('spots a name without the prefix', function (): void {
    $extension = new class extends AbstractExtension {
        public function getFunctions(): array
        {
            return [new TwigFunction('attrs', static fn (): string => ''), new TwigFunction('sy_ok', static fn (): string => '')];
        }

        public function getFilters(): array
        {
            return [new TwigFilter('plainText', static fn (): string => '')];
        }

        public function getTests(): array
        {
            return [new TwigTest('sy_Filled', static fn (): bool => true), new TwigTest('sylament_styles', static fn (): bool => true)];
        }
    };

    $names = [];

    foreach ([...$extension->getFunctions(), ...$extension->getFilters(), ...$extension->getTests()] as $callable) {
        $names[] = ['kind' => 'any', 'name' => $callable->getName(), 'extension' => $extension::class];
    }

    expect(TwigNames::unprefixed($names))->toHaveCount(3)
        ->and(implode(' ', TwigNames::unprefixed($names)))->toContain('attrs', 'plainText', 'sy_Filled');
});

it('reads an attribute-declared extension as the class its attributes sit on', function (): void {
    expect(TwigNames::owner(new AttributeExtension(TwigNames::class)))->toBe(TwigNames::class)
        ->and(TwigNames::owner(new class extends AbstractExtension {}))->toStartWith(AbstractExtension::class);
});

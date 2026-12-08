<?php

declare(strict_types=1);

use Sylament\Forms\Components\Field;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Tests\Infrastructure\ComponentRegistry;
use Sylament\Website\Page\FieldFeatures;

it('gives every field its common tags first, then, in map order, each section whose trait the registry finds on it or whose class it is', function (string $field): void {
    $has = static fn(array $section): bool => array_any(
        array_keys($section['traits']),
        static fn(string $traitOrClass): bool => trait_exists($traitOrClass)
            ? in_array($field, ComponentRegistry::componentsUsing($traitOrClass), true)
            : is_a($field, $traitOrClass, true),
    );
    $page = static fn(string $target): string => explode('#', $target, 2)[0];
    $expected = [];

    foreach (FieldFeatures::GROUPS as $label => $common) {
        $tags = [$common];

        foreach (FieldFeatures::SECTIONS as $target => $section) {
            if ($page($target) === $page($common['target']) && $has($section)) {
                $tags[] = ['label' => $section['label'], 'target' => $target];
            }
        }

        $expected[] = ['label' => $label, 'tags' => $tags];
    }

    expect(FieldFeatures::rows($field))->toBe($expected);
})->with(fn(): array => array_filter(
    ComponentRegistry::componentsImplementing(HasValidationConstraints::class),
    static fn(string $class): bool => is_subclass_of($class, Field::class),
));

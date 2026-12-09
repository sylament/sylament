<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Forms\Components\Concerns\HasAffixes;
use Sylament\Forms\Components\Concerns\HasExtraInputAttributes;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Tests\Architecture\Documentation\FieldFeatures;
use Sylament\Website\Page\FieldFeatures as FieldFeatureTags;

/**
 * Convention test for the forms docs: Field features and Validation hold only the sections the compiler's map
 * names, a mapped section names the fields that have its feature, and each field's page names its class, from
 * which the compiler writes the tags under its title. The fields a section names are a fact the code also holds,
 * so the scan derives them from it, and a trait that gains a composer fails here until the docs say so.
 */

it('names in each shared section exactly the fields that have its feature', function (): void {
    expect(FieldFeatures::sectionMismatches(FieldFeatureTags::SECTIONS, array_column(FieldFeatureTags::GROUPS, 'target'), FieldFeatures::sectionPages(), FieldFeatures::fieldsWith(...), array_keys(FieldFeatures::fields())))->toBe([]);
});

it('names its field as the component of each field page', function (): void {
    $pages = FieldFeatures::fieldPages();

    expect($pages)->not->toBe([])
        ->and(FieldFeatures::componentMismatches($pages, FieldFeatures::componentOf(...)))->toBe([]);
});

it('finds a section that names the wrong fields, an unmapped section, a missing one and a field page naming no or another component', function (): void {
    $sections = [
        'forms/fields.md#adding-affixes' => ['label' => 'Affixes', 'traits' => [HasAffixes::class => 'prefix()']],
        'forms/fields.md#adding-attributes-to-the-input' => ['label' => 'Input attributes', 'traits' => [HasExtraInputAttributes::class => 'extraInputAttributes()']],
    ];
    $fieldsWith = static fn(string $trait): array => ['Select', 'TextInput'];
    $fields = "## Common features\n\nEvery field has these.\n\n## Adding affixes\n\n`TextInput` takes `prefix()`.\n\n## Adding attributes to the input\n\nEvery Sylament field except `Hidden` takes `extraInputAttributes()`.\n\n## Making a field read-only\n\n`TextInput` takes `readOnly()`.\n";

    expect(FieldFeatures::sectionMismatches($sections, ['forms/fields.md#common-features', 'forms/validation.md#common-constraints'], ['forms/fields.md' => $fields], $fieldsWith, ['Hidden', 'Select', 'TextInput', 'Textarea']))
        ->toBe([
            "forms/fields.md#making-a-field-read-only: neither a group's common section nor one the map names",
            'forms/validation.md#common-constraints: no such section',
            'forms/fields.md#adding-affixes: the line naming `prefix()` names [TextInput], the code gives it to [Select, TextInput]',
            'forms/fields.md#adding-attributes-to-the-input: the line naming `extraInputAttributes()` names [Select, TextInput, Textarea], the code gives it to [Select, TextInput]',
        ])
        ->and(FieldFeatures::componentMismatches(
            [Select::class => 'forms/select.md', TextInput::class => 'forms/text-input.md'],
            static fn(string $path): ?string => $path === 'forms/select.md' ? null : Textarea::class,
        ))
        ->toBe([
            'forms/select.md: its component is missing, the page documents Sylament\Forms\Components\Select',
            'forms/text-input.md: its component is Sylament\Forms\Components\Textarea, the page documents Sylament\Forms\Components\TextInput',
        ]);
});

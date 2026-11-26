<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Section;
use Sylament\Tests\Architecture\Source\RedeclarableProperties;

/**
 * An application redeclares the properties `RedeclarableProperties::PINNED` lists, so their staticness and type are
 * a promise (`docs/internals/stability.md`, row P4b).
 */

it('finds a pinned property whose type, staticness or declaring class changed', function (): void {
    expect(RedeclarableProperties::drift([
        [Section::class, 'template', false, '?string'],
        [Page::class, 'layout', false, 'string'],
        [Page::class, 'heading', false, 'string|null'],
        [Section::class, 'headline', false, 'string'],
        [Dashboard::class, 'title', true, '?string'],
    ]))->toBe([
        Section::class . '::$template is protected string, pinned as protected ?string.',
        Page::class . '::$layout is protected static string, pinned as protected string.',
        Section::class . '::$headline is not declared.',
        Dashboard::class . '::$title is declared on Sylament\Panels\Pages\Page.',
    ]);
});

it("keeps every redeclarable property's type", function (): void {
    expect(RedeclarableProperties::drift(RedeclarableProperties::PINNED))->toBe([]);
});

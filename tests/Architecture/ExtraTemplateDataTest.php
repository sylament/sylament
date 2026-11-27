<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Support\Components\ViewComponent;
use Sylament\Tests\Architecture\Source\ExtraTemplateData;

/**
 * Every template of a schema component reads `get`, `operation` and `record`, and every column template `record`,
 * because each override of `getExtraTemplateData()` merges its parent's (`.claude/rules/php.md`).
 */

it('merges the parent context in every shipped override of getExtraTemplateData()', function (): void {
    $sources = ExtraTemplateData::shipped();

    expect($sources)->not->toBe([])
        ->and(ExtraTemplateData::violations($sources))->toBe([]);
});

it('spots an override that drops its parent context, and a root nothing defines', function (): void {
    $sources = [
        'Root.php' => '<?php namespace App; class Root { public function getExtraTemplateData(): array { return []; } }',
        'Merging.php' => '<?php namespace App; class Merging extends Root { public function getExtraTemplateData(): array { return [...parent::getExtraTemplateData(), "a" => 1]; } }',
        'Dropping.php' => '<?php namespace App; class Dropping extends Root { public function getExtraTemplateData(): array { return ["get" => $this->getExtraTemplateData()]; } }',
    ];

    expect(ExtraTemplateData::violations($sources, root: 'App\Root'))->toBe(['App\Dropping::getExtraTemplateData()'])
        ->and(ExtraTemplateData::violations($sources))->toBe([
            'App\Dropping::getExtraTemplateData()',
            'App\Root::getExtraTemplateData()',
            ViewComponent::class . '::getExtraTemplateData() (the exempted root) is not defined',
        ]);
});

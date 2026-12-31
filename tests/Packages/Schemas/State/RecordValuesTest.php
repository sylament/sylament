<?php

declare(strict_types=1);

use Sylament\Schemas\State\RecordValues;
use Sylament\Tests\Fixtures\Schemas\Record\CardShade;
use Sylament\Tests\Fixtures\Schemas\Record\ManuscriptWriter;

describe('withoutBlanks()', function (): void {
    it('drops blank values, and repeats when asked, each together with its related record', function (): void {
        $ada = new ManuscriptWriter('Ada');
        $bo = new ManuscriptWriter('Bo');
        $cy = new ManuscriptWriter('Cy');
        $walk = new RecordValues(['', 'x', 'y', 'x', null], [$ada, $bo, $cy, $ada, $bo], true);

        $filled = $walk->withoutBlanks();
        $distinct = $walk->withoutBlanks(isDistinct: true);

        expect($filled->values)->toBe(['x', 'y', 'x'])
            ->and($filled->relatedRecords)->toBe([$bo, $cy, $ada])
            ->and($distinct->values)->toBe(['x', 'y'])
            ->and($distinct->relatedRecords)->toBe([$bo, $cy])
            ->and($distinct->isList)->toBeTrue()
            ->and($walk->values)->toHaveCount(5);
    });

    it('keeps zero and false, which are not blank', function (): void {
        $walk = new RecordValues([0, '0', false, '', null], [null, null, null, null, null], true);

        expect($walk->withoutBlanks()->values)->toBe([0, '0', false]);
    });

    it('tells repeated enums apart, which no cast to string could', function (): void {
        $walk = new RecordValues([CardShade::Ivory, CardShade::Slate, CardShade::Ivory], [null, null, null], true);

        expect($walk->withoutBlanks(isDistinct: true)->values)->toBe([CardShade::Ivory, CardShade::Slate]);
    });
});

describe('toState()', function (): void {
    it('answers a list as a state, null when it is empty, and the bare value of a path that crossed no collection', function (array $values, bool $isList, mixed $state): void {
        expect((new RecordValues($values, array_fill(0, count($values), null), $isList))->toState())->toBe($state);
    })->with([
        'a list of one' => [['a'], true, ['a']],
        'an empty list' => [[], true, null],
        'one value' => [['a'], false, 'a'],
        'no value' => [[], false, null],
    ]);
});

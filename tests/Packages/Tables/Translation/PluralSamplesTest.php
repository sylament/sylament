<?php

declare(strict_types=1);

use Sylament\Tables\Translation\PluralSamples;

it('samples each plural category a locale gives an integer, with 1.5 standing for an other no integer reaches', function (string $locale, array $samples): void {
    expect($this::getContainer()->get(PluralSamples::class)->forLocale($locale))->toBe($samples);
})->with([
    'en: one and other' => ['en', ['one' => 1, 'other' => 2]],
    'sk: many holds fractions only' => ['sk', ['one' => 1, 'few' => 2, 'other' => 5]],
    'pl: no integer is other' => ['pl', ['one' => 1, 'few' => 2, 'many' => 5, 'other' => 1.5]],
    'ru: one holds 21 too' => ['ru', ['one' => 1, 'few' => 2, 'many' => 5, 'other' => 1.5]],
    'ar: all six' => ['ar', ['zero' => 0, 'one' => 1, 'two' => 2, 'few' => 3, 'many' => 11, 'other' => 100]],
    'fr: many first reached at a million' => ['fr', ['one' => 1, 'many' => 1000000, 'other' => 2]],
]);

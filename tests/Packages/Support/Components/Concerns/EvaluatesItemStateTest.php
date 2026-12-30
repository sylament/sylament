<?php

declare(strict_types=1);

use Sylament\Support\Enums\FontFamily;
use Sylament\Support\Enums\FontWeight;
use Sylament\Tables\Columns\ColorColumn;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderJar;

it('hands a closure each value of a list, never the list, beside the record the value was read off', function (Closure $column, string $first = '10', string $second = '20'): void {
    $larder = new Larder('Pantry');
    $larder->addJar($plum = new LarderJar('plum.png', position: 10));
    $larder->addJar($fig = new LarderJar('fig.png', position: 20));
    $plum->id = 1;
    $fig->id = 2;

    $seen = [];
    $spy = static function (mixed $answer) use (&$seen): Closure {
        return static function (mixed $state, ?LarderJar $relatedRecord) use (&$seen, $answer): mixed {
            $seen[] = sprintf('%s of jar %s', is_scalar($state) ? $state : get_debug_type($state), $relatedRecord->id ?? 'none');

            return $answer;
        };
    };

    $this->renderViewComponent($column($spy)->record($larder));

    expect(array_values(array_unique($seen)))->toBe(["{$first} of jar 1", "{$second} of jar 2"]);
})->with([
    'formatStateUsing()' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->badge()->formatStateUsing($spy('x'))],
    'the affixes, on a joined list too' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->prefix($spy('<'))->suffix($spy('>'))],
    'limit()' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->limit($spy(1), $spy('…'))],
    'words()' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->formatStateUsing('two words')->words($spy(1), $spy('…'))],
    'html() and markdown()' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->html($spy(false))->markdown($spy(true))],
    'the CommonMark settings' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->markdown()->commonMarkOptions($spy([]))->commonMarkExtensions($spy([]))],
    'date()' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->date($spy('Y'), $spy(null))->timezone($spy('UTC'))],
    'since()' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->since($spy('UTC'))],
    'the date tooltips' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->badge()->dateTooltip($spy('Y'), $spy(null))->timezone($spy('UTC'))],
    'sinceTooltip()' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->badge()->sinceTooltip($spy('UTC'))],
    'money()' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->money($spy('USD'), $spy(100), $spy('en_US'), $spy(1))],
    'numeric() in a locale' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->numeric(decimalPlaces: $spy(1), maxDecimalPlaces: $spy(null), locale: $spy('en_US'))],
    'numeric() between separators' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->numeric($spy(null), $spy(','), $spy('.'), $spy(1))],
    'the font' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->listWithLineBreaks()->weight($spy(FontWeight::Bold))->fontFamily($spy(FontFamily::Mono))->size($spy('lg'))],
    'the color and the icon' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->listWithLineBreaks()->color($spy('success'))->icon($spy('support:star'))->iconColor($spy('danger'))],
    'the color and icon maps, whole and per entry' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->badge()->colors($spy(['success' => $spy(true)]))->icons($spy(['support:star' => $spy(true)]))],
    'the tooltip and the url' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->listWithLineBreaks()->tooltip($spy('Jar'))->url($spy('/jars'))],
    'the copy control' => [fn(Closure $spy): Column => TextColumn::make('jars.position')->badge()->copyable($spy(true))->copyableState($spy('x'))->copyMessage($spy('Done'))->copyMessageDuration($spy(500))],
    'an icon' => [fn(Closure $spy): Column => IconColumn::make('jars.position')->boolean($spy(true))->trueIcon($spy('support:star'))->trueColor($spy('info'))->size($spy('lg'))->tooltip($spy('Jar'))->url($spy('/jars'))],
    'a color' => [fn(Closure $spy): Column => ColorColumn::make('jars.position')->copyable($spy(true))->copyableState($spy('x'))->copyMessage($spy('Done'))->copyMessageDuration($spy(500))->tooltip($spy('Jar'))->url($spy('/jars'))],
    'an image' => [fn(Closure $spy): Column => ImageColumn::make('jars.label')->disk($spy('primary.storage'))->checkFileExistence($spy(false))->visibility($spy('public'))->alt($spy('Jar'))->extraImgAttributes($spy([]))->tooltip($spy('Jar'))->url($spy('/jars')), 'plum.png', 'fig.png'],
    'the default image' => [fn(Closure $spy): Column => ImageColumn::make('jars.label')->defaultImageUrl($spy('https://img.example.com/jar.png')), 'plum.png', 'fig.png'],
]);

it('evaluates a getter asked about no value on the whole state, and one asked about null on null', function (): void {
    $column = TextColumn::make('tags')->record(['tags' => ['oak', 'ash']])
        ->prefix(fn(mixed $state): string => get_debug_type($state))
        ->weight(fn(mixed $state): string => get_debug_type($state));

    expect([$column->getPrefix(), $column->getWeightClass()])->toBe(['array', 'array'])
        ->and([$column->getPrefix(null), $column->getWeightClass(null)])->toBe(['null', 'null']);
});

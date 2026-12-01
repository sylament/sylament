<?php

declare(strict_types=1);

use Sylament\Website\Output\Html;

it('drops blank lines between tags', function (): void {
    expect(Html::collapseBlankLines("<div>\n\n    <span>a</span>\n    \n\n</div>"))
        ->toBe("<div>\n    <span>a</span>\n</div>");
});

it('keeps a textarea value across collapsing', function (): void {
    expect(Html::collapseBlankLines("<textarea>a\n\nb</textarea>"))->toBe('<textarea>a&#10;&#10;b</textarea>');
});

it('keeps a pre block across collapsing', function (): void {
    expect(Html::collapseBlankLines("<div>\n\n<pre class=\"x\">a\n\nb</pre>\n</div>"))
        ->toBe("<div>\n<pre class=\"x\">a&#10;&#10;b</pre>\n</div>");
});

it('keeps an opening tag that spans lines', function (): void {
    expect(Html::collapseBlankLines("<div>\n<textarea\n  id=\"x\">a\n\nb</textarea>\n</div>"))
        ->toBe("<div>\n<textarea\n  id=\"x\">a&#10;&#10;b</textarea>\n</div>");
});

it("finds a live root among a root's controllers", function (string $html, bool $expected): void {
    expect(Html::hasLiveRoot($html))->toBe($expected);
})->with([
    'alone' => ['<div id="x" data-controller="live" data-live-name-value="Docs:TableExample">', true],
    'first of several' => ['<div data-controller="live sylament--forms--select">', true],
    'last of several' => ['<div data-controller="sylament--forms--select live">', true],
    'none' => ['<div data-controller="sylament--forms--select">', false],
    'a name that only ends in live' => ['<div data-controller="sylament--support--live">', false],
    'a name that only starts with live' => ['<div data-controller="live-host">', false],
    'no controller' => ['<div class="live">', false],
]);

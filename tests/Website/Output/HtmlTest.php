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

it('removes the live controller and keeps the others', function (): void {
    expect(Html::stripLiveController('<div data-controller="live sylament--forms--select">'))
        ->toBe('<div data-controller="sylament--forms--select">');
});

it('drops a data-controller left without a controller', function (): void {
    expect(Html::stripLiveController('<div id="docs_x_1" data-controller="live" data-live-name-value="Docs:TableExample">'))
        ->toBe('<div id="docs_x_1" data-live-name-value="Docs:TableExample">');
});

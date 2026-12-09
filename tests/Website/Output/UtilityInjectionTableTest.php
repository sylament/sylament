<?php

declare(strict_types=1);

use Sylament\Website\Output\UtilityInjectionTable;
use Sylament\Website\Page\UtilityName;
use Sylament\Website\Page\UtilitySet;

beforeEach(function (): void {
    $this->set = new UtilitySet("Names a field's closure can take", [
        new UtilityName('state', 'mixed', 'The state, after its casts.'),
        new UtilityName('record', 'object|array|null', 'The record, or null when <none> is bound & the form is "new".'),
    ]);
});

it('writes a collapsed details holding a table, with no blank line to end the HTML block', function (): void {
    expect(UtilityInjectionTable::html($this->set))->toBe(<<<'HTML'
        <details class="sy-docs-utility-injection">
        <summary>Names a field&#039;s closure can take</summary>
        <table>
        <thead>
        <tr><th>Name</th><th>Type</th><th>Description</th></tr>
        </thead>
        <tbody>
        <tr><td><code>$state</code></td><td><code>mixed</code></td><td>The state, after its casts.</td></tr>
        <tr><td><code>$record</code></td><td><code>object|array|null</code></td><td>The record, or null when &lt;none&gt; is bound &amp; the form is &quot;new&quot;.</td></tr>
        </tbody>
        </table>
        </details>
        HTML);
});

it('escapes a type as code, so an angle bracket never opens a tag', function (): void {
    $html = UtilityInjectionTable::html(new UtilitySet('T', [new UtilityName('items', 'array<string, Item>', 'D')]));

    expect($html)->toContain('<td><code>array&lt;string, Item&gt;</code></td>');
});

it('writes a plain table with a lead-in, escaping every pipe, the type of a union in its code span included', function (): void {
    expect(UtilityInjectionTable::markdown($this->set))->toBe(<<<'MD'
        Names a field's closure can take:

        | Name | Type | Description |
        | --- | --- | --- |
        | `$state` | `mixed` | The state, after its casts. |
        | `$record` | `object\|array\|null` | The record, or null when <none> is bound & the form is "new". |
        MD);
});

it('keeps a pipe of a description and a line break in one cell', function (): void {
    $markdown = UtilityInjectionTable::markdown(new UtilitySet('T', [new UtilityName('mode', 'string', "One of a | b\nor c.")]));

    expect($markdown)->toContain('| `$mode` | `string` | One of a \| b or c. |');
});

<?php

declare(strict_types=1);

use Sylament\Tables\Columns\ToggleColumn;
use Sylament\Tests\Fixtures\Entity\ColumnKindSample;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Tables\Authorization\EditableHost;
use Sylament\Tests\Fixtures\Tables\Selectors;

const AUTHORIZED_COLUMN_SWITCH = ' input[role="switch"]';

it('disables a cell whose record the user may not update', function (string $control, string $field, string $input): void {
    $this->seed($sealed = new ColumnKindSample('Sealed'));
    $this->seed($open = new ColumnKindSample('Open'));

    $tester = $this->createLiveComponent(EditableHost::class, ['control' => $control, 'authorization' => 'update'])->actingAs(new User('ada@example.com'))->refresh();
    $crawler = $tester->render()->crawler();

    expect($crawler)->toContainElement(Selectors::cell((string) $sealed->id, $field) . " {$input}[disabled]")
        ->and($crawler)->toContainElement(Selectors::cell((string) $open->id, $field) . " {$input}:not([disabled])")
        ->and($crawler->html())->not->toContain('voted on by body')
        ->and((string) $tester->response()->getContent())->not->toContain('voted on by body');
})->with([
    'checkbox' => ['checkbox', 'flagged', 'input[type="checkbox"]'],
    'select' => ['select', 'flagged', 'select'],
    'text input' => ['text', 'body', 'input[type="text"]'],
    'toggle' => ['toggle', 'flagged', 'input[role="switch"]'],
]);

it('refuses a forged write to a denied cell', function (string $control, string $field, bool|string $input, bool|string $denied, bool|string $granted): void {
    $this->seed($sealed = new ColumnKindSample('Sealed'));
    $this->seed($open = new ColumnKindSample('Open'));

    $this->createLiveComponent(EditableHost::class, ['control' => $control, 'authorization' => 'update'])->actingAs(new User('ada@example.com'))
        ->call('updateTableColumnState', ['column' => $field, 'record' => (string) $sealed->id, 'input' => $input])
        ->call('updateTableColumnState', ['column' => $field, 'record' => (string) $open->id, 'input' => $input]);

    expect($this->reload($sealed)->{$field})->toBe($denied)
        ->and($this->reload($open)->{$field})->toBe($granted);
})->with([
    'checkbox' => ['checkbox', 'flagged', true, false, true],
    'select' => ['select', 'flagged', '1', false, true],
    'text input' => ['text', 'body', 'Changed', 'Sealed', 'Changed'],
    'toggle' => ['toggle', 'flagged', true, false, true],
]);

it('refuses a forged write from nobody signed in', function (): void {
    $this->seed($open = new ColumnKindSample('Open'));

    $this->createLiveComponent(EditableHost::class, ['control' => 'toggle', 'authorization' => 'update'])
        ->call('updateTableColumnState', ['column' => 'flagged', 'record' => (string) $open->id, 'input' => true]);

    expect($this->reload($open)->flagged)->toBeFalse();
});

it('asks the given ability with the record', function (): void {
    $this->seed($tagged = new ColumnKindSample('Tagged'));
    $this->seed($other = new ColumnKindSample('Open'));

    $crawler = $this->createLiveComponent(EditableHost::class, ['control' => 'toggle', 'authorization' => 'tag'])->actingAs(new User('ada@example.com'))->refresh()->render()->crawler();

    expect($crawler)->toContainElement(Selectors::cell((string) $tagged->id, 'flagged') . AUTHORIZED_COLUMN_SWITCH . ':not([disabled])')
        ->and($crawler)->toContainElement(Selectors::cell((string) $other->id, 'flagged') . AUTHORIZED_COLUMN_SWITCH . '[disabled]');
});

it('checks nothing without authorize()', function (): void {
    $this->seed($sealed = new ColumnKindSample('Sealed'));

    $tester = $this->createLiveComponent(EditableHost::class, ['control' => 'toggle', 'authorization' => 'none'])->actingAs(new User('ada@example.com'))->call('updateTableColumnState', ['column' => 'flagged', 'record' => (string) $sealed->id, 'input' => true]);

    expect($this->reload($sealed)->flagged)->toBeTrue()
        ->and($tester->render()->crawler())->toContainElement(Selectors::cell((string) $sealed->id, 'flagged') . AUTHORIZED_COLUMN_SWITCH . ':not([disabled])');
});

it('throws for a string ability without a checker', function (): void {
    $column = ToggleColumn::make('flagged')->authorize('update')->record(new ColumnKindSample('Open'));
    $column->setAuthorizationChecker(null);

    expect(fn(): bool => $column->isDisabled())->toThrow(LogicException::class, 'symfony/security-bundle');
});

it('answers authorize(true) and authorize(false) by the bool', function (string $authorization, bool $disabled): void {
    $this->seed($open = new ColumnKindSample('Open'));

    $crawler = $this->createLiveComponent(EditableHost::class, ['control' => 'toggle', 'authorization' => $authorization])->actingAs(new User('ada@example.com'))->refresh()->render()->crawler();

    expect($crawler)->toContainElement(Selectors::cell((string) $open->id, 'flagged') . AUTHORIZED_COLUMN_SWITCH . ($disabled ? '[disabled]' : ':not([disabled])'));
})->with([
    'true' => ['bool:true', false],
    'false' => ['bool:false', true],
]);

it('answers a closure by the decision it returns', function (string $answer, bool $disabled): void {
    $this->seed($sealed = new ColumnKindSample('Sealed'));

    $crawler = $this->createLiveComponent(EditableHost::class, ['control' => 'toggle', 'authorization' => 'closure:' . $answer])->actingAs(new User('ada@example.com'))->refresh()->render()->crawler();

    expect($crawler)->toContainElement(Selectors::cell((string) $sealed->id, 'flagged') . AUTHORIZED_COLUMN_SWITCH . ($disabled ? '[disabled]' : ':not([disabled])'));
})->with([
    'a granting bool' => ['granted', false],
    'a null' => ['null', true],
    'a deny response' => ['deny', true],
    'the record it is handed' => ['record', true],
]);

it('refuses a closure answer that is no decision', function (string $answer): void {
    $this->seed(new ColumnKindSample('Open'));

    try {
        $this->createLiveComponent(EditableHost::class, ['control' => 'toggle', 'authorization' => 'closure:' . $answer])->actingAs(new User('ada@example.com'))->refresh();
    } catch (Throwable $throwable) {
        while ($throwable->getPrevious() instanceof Throwable) {
            $throwable = $throwable->getPrevious();
        }
    }

    expect($throwable ?? null)->toBeInstanceOf(LogicException::class)
        ->and($throwable->getMessage())->toContain('[flagged]');
})->with([
    'an int' => ['int'],
    'a vote' => ['vote'],
    'an uninitialized decision' => ['uninitialized'],
]);

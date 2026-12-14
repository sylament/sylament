<?php

declare(strict_types=1);

use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\BulkAction;
use Sylament\Actions\Testing\TestAction;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\ActionSetsProductTable;
use Sylament\Tests\Fixtures\Tables\AlignedColumnsTable;
use Sylament\Tests\Fixtures\Tables\Selectors;

it('files a plain action made bulk among the record actions, so a bulk mount still runs it over the selection while the table offers no checkboxes', function (): void {
    $this->seed($lamp = new Product('Lamp'), new Product('Vase'));

    $tester = $this->createLiveComponent(ActionSetsProductTable::class, ['setup' => 'peeking']);

    expect($tester->render()->crawler()->filter(Selectors::RECORD_CHECKBOX))->toHaveCount(0)
        ->and($this->createLiveComponent(ActionSetsProductTable::class, ['setup' => 'toolbarPushed'])->render()->crawler()->filter(Selectors::RECORD_CHECKBOX))->toHaveCount(2);

    $tester->selectTableRecords([$lamp])->callAction(TestAction::make('peek')->table()->bulk());

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['peek read Lamp']);
});

it("runs a group's member mounted by its own name", function (): void {
    $this->createLiveComponent(ActionSetsProductTable::class)->callAction(TestAction::make('print')->table());

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['print']);
});

it('evicts a replaced set by identity, so an action another set registered later under the same name keeps running', function (): void {
    $this->createLiveComponent(ActionSetsProductTable::class, ['setup' => 'shadowed'])->callAction(TestAction::make('note')->table());

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['toolbar note']);
});

it('leaves a name no action once the set that last registered it is replaced, although an earlier set still shows its trigger', function (): void {
    $tester = $this->createLiveComponent(ActionSetsProductTable::class, ['setup' => 'evicted']);

    expect($tester->render()->crawler())->toContainElement(Selectors::HEADER_ACTIONS . ' button', 'Note');

    $tester->call('mountAction', ['name' => 'note', 'context' => ['table' => true]]);

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

    $tester->call('mountAction', ['name' => 'export', 'context' => ['table' => true]]);

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['export']);
});

it('keeps an action another list still holds when the set that held it too is replaced', function (): void {
    $table = new AlignedColumnsTable()->getTable();
    $note = Action::make('note');

    $table->headerActions([$note]);
    $table->toolbarActions([$note]);
    $table->toolbarActions([Action::make('export')]);

    expect($table->getAction('note'))->toBe($note)
        ->and($table->getAction('export'))->toBeInstanceOf(Action::class);
});

it('refuses a bulk action made bulk(false), naming it, because a BulkAction always runs on the selected records', function (): void {
    $table = new AlignedColumnsTable()->getTable();

    expect(static fn(): Table => $table->toolbarActions([BulkAction::make('archive')->bulk(false)]))
        ->toThrow(LogicException::class, 'The bulk action [archive] is made bulk(false), but a BulkAction always runs on the selected records; make it an Action instead.');
});

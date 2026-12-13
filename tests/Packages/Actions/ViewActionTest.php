<?php

declare(strict_types=1);

use Sylament\Actions\ActionGroup;
use Sylament\Actions\ViewAction;
use Sylament\Tests\Fixtures\Actions\RecordActionsHost;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('reads "View" in gray, with an eye on its own and inside a dropdown', function (): void {
    $bare = $this->renderViewComponent(ViewAction::make());

    expect($bare)->toContainElement('button' . SupportSelectors::GRAY, 'eye-20-solidView')
        ->and($bare)->toContainElement(SupportSelectors::ICON, 'eye-20-solid')
        ->and($this->renderViewComponent(ActionGroup::make([ViewAction::make()])))->toContainElement(SupportSelectors::DROPDOWN_ITEM . SupportSelectors::GRAY . ' ' . SupportSelectors::ICON, 'eye-20-solid');
});

it("fills a disabled form from the bound record, headed \"View\" and the record's title, with one Close button", function (): void {
    $this->seed($lamp = new Product('Lamp'));

    $tester = $this->createLiveComponent(RecordActionsHost::class)
        ->call('mountAction', ['name' => 'view', 'context' => ['recordKey' => (string) $lamp->id]])
        ->assertSchemaStateSet(['name' => 'Lamp']);

    expect($tester->render()->crawler())->toContainElement(SupportSelectors::MODAL_HEADING, 'View Lamp')
        ->toContainElement(SupportSelectors::OPEN_MODAL . ' input[name="name"][disabled]')
        ->toContainButtons(SupportSelectors::MODAL_FOOTER_ACTIONS, ['Close']);
});

it('calls a mounted view to no effect', function (): void {
    $this->seed($lamp = new Product('Lamp'));

    $this->createLiveComponent(RecordActionsHost::class)
        ->call('mountAction', ['name' => 'view', 'context' => ['recordKey' => (string) $lamp->id]])
        ->callMountedAction()
        ->assertActionNotMounted()
        ->assertNotNotified();

    expect($this->reload($lamp))->toBeRecord(name: 'Lamp');
});

it("shows the schema its host's resolver answers when it declares none, disabled", function (): void {
    $this->seed($lamp = new Product('Lamp'));

    $tester = $this->createLiveComponent(RecordActionsHost::class)
        ->call('mountAction', ['name' => 'viewResolved', 'context' => ['recordKey' => (string) $lamp->id]])
        ->assertSchemaStateSet(['name' => 'Lamp']);

    expect($tester->render()->crawler())->toContainElement(SupportSelectors::OPEN_MODAL . ' input[name="name"][disabled]');
});

it('is headed by the bare verb when nothing names its record', function (): void {
    expect($this->createLiveComponent(RecordActionsHost::class)->mountAction('viewBare')->render()->crawler())
        ->toContainElement(SupportSelectors::MODAL_HEADING, 'View');
});

it('heads a clone of the action with the record bound to the clone, not the one it was cloned from', function (): void {
    $this::getContainer();
    $this->seed($first = new Product('First'), $second = new Product('Second'));

    $original = ViewAction::make()->recordTitleAttribute('name')->record($this->reload($first));
    $clone = $original->getClone();
    $clone->record($this->reload($second));

    expect((string) $original->getModalHeading())->toBe('View First')
        ->and((string) $clone->getModalHeading())->toBe('View Second');
});

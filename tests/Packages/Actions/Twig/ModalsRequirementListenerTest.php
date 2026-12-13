<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Actions\ModalsOmittingHost;
use Sylament\Tests\Fixtures\Schemas\HookLog;

it('fails the request that mounts a modal action on a host whose template omits the Modals tag, naming the tag', function (): void {
    $tester = $this->createLiveComponent(ModalsOmittingHost::class);

    expect(fn() => $tester->mountAction('confirm'))
        ->toThrow(LogicException::class, ModalsOmittingHost::class . " mounted the [confirm] action, whose modal needs <twig:SylamentActions:Modals /> in the component's template.");
});

it('answers the refused mount with no state, so the browser keeps its stack and a later root action still runs', function (): void {
    $tester = $this->createLiveComponent(ModalsOmittingHost::class);

    try {
        $tester->mountAction('confirm');
    } catch (LogicException) {
    }

    expect($tester->response()->getStatusCode())->toBe(500)
        ->and($tester->response()->getContent())->not->toContain('data-live-props-value');

    $this->createLiveComponent(ModalsOmittingHost::class)->mountAction('quick')->assertActionNotMounted();

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['quick']);
});

<?php

declare(strict_types=1);

use PHPUnit\Framework\AssertionFailedError;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Actions\Testing\Testable;
use Sylament\Tests\Fixtures\Actions\AnnouncingHost;
use Sylament\Tests\Fixtures\Actions\ToolbarHost;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

it("creates actions' own tester for a test case that composes actions' trait alone", function (): void {
    $testCase = new class ('actions alone') extends KernelTestCase {
        use InteractsWithLiveComponents;

        public function tester(string $name): Testable
        {
            return $this->createLiveComponent($name);
        }
    };

    expect($testCase->tester(ToolbarHost::class)::class)->toBe(Testable::class);
});

it('refuses a test.client that is no KernelBrowser, naming what it is', function (): void {
    $this::getContainer()->set('test.client', static fn(): stdClass => new stdClass());

    expect(fn() => $this->createLiveComponent(ToolbarHost::class))
        ->toThrow(LogicException::class, 'The [test.client] service is a [stdClass], not a [' . KernelBrowser::class . '].');
});

it("asserts the events its tester's component emitted, and fails naming the component for one it did not", function (): void {
    $tester = $this->createLiveComponent(AnnouncingHost::class)->call('announce');

    $this->assertComponentEmitEvent($tester, 'restocked')->withData(['sku' => 'A1']);
    $this->assertComponentNotEmitEvent($tester, 'never-sent');

    expect(fn() => $this->assertComponentEmitEvent($tester, 'never-sent'))
        ->toThrow(AssertionFailedError::class, 'The component "Actions:AnnouncingHost" did not emit event "never-sent".')
        ->and(fn() => $this->assertComponentNotEmitEvent($tester, 'restocked'))
        ->toThrow(AssertionFailedError::class, 'The component "Actions:AnnouncingHost" did emit event "restocked".');
});

it("asserts the browser events its tester's component dispatched, and fails naming the component for one it did not", function (): void {
    $tester = $this->createLiveComponent(AnnouncingHost::class)->call('announce');

    $this->assertComponentDispatchBrowserEvent($tester, 'sy:announced')->withPayload(['sku' => 'A1']);
    $this->assertComponentNotDispatchBrowserEvent($tester, 'sy:never-sent');

    expect(fn() => $this->assertComponentDispatchBrowserEvent($tester, 'sy:never-sent'))
        ->toThrow(AssertionFailedError::class, 'The component "Actions:AnnouncingHost" did no dispatch browser event "sy:never-sent".')
        ->and(fn() => $this->assertComponentNotDispatchBrowserEvent($tester, 'sy:announced'))
        ->toThrow(AssertionFailedError::class, 'The component "Actions:AnnouncingHost" did dispatch browser event "sy:announced".');
});

it("keeps asserting the events of UX's own tester, which the alias of UX's method creates", function (): void {
    $tester = $this->createTestLiveComponent(AnnouncingHost::class)->call('announce');

    $this->assertComponentEmitEvent($tester, 'restocked');
    $this->assertComponentDispatchBrowserEvent($tester, 'sy:announced');
    $this->assertComponentNotEmitEvent($tester, 'never-sent');
    $this->assertComponentNotDispatchBrowserEvent($tester, 'sy:never-sent');
});

<?php

declare(strict_types=1);

use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Actions\Testing\Testable;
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

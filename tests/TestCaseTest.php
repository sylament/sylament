<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Support\Configuration\ComponentManager;

it('applies a configureUsing() closure within its test', function (): void {
    $this::getContainer();

    TextInput::configureUsing(fn(TextInput $input): TextInput => $input->prefix('leak'));

    expect(TextInput::make('a')->getPrefixLabel())->toBe('leak');
});

it('never carries a configureUsing() closure into the next test', function (): void {
    $this::getContainer();

    expect(TextInput::make('a')->getPrefixLabel())->toBeNull();
});

it('sees a silenced deprecation a test expects, so a test can pin the one shipped code triggers', function (): void {
    $this->expectUserDeprecationMessage('Since sylament/tests 0.1: Probe.');

    trigger_deprecation('sylament/tests', '0.1', 'Probe.');
});

it('holds a static instance a test sets without booting the kernel', function (): void {
    ComponentManager::setInstance(new ComponentManager());

    expect(ComponentManager::getInstance())->toBeInstanceOf(ComponentManager::class);
});

it('never carries a static instance into the next test, booted or not', function (): void {
    expect(fn(): ComponentManager => ComponentManager::getInstance())->toThrow(RuntimeException::class);
});

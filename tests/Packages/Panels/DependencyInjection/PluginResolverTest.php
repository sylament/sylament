<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\PluginResolver;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Panels\Plugins\BuildTimeRead;
use Sylament\Tests\Fixtures\Panels\Plugins\GreetingPlugin;
use Sylament\Tests\Fixtures\Panels\Plugins\UnregisteredPlugin;
use Symfony\Component\Console\Tester\CommandTester;

it('builds with new before boot', function (): void {
    $resolver = new PluginResolver();

    expect($resolver->instantiate(UnregisteredPlugin::class))->toBeInstanceOf(UnregisteredPlugin::class)
        ->and(fn (): GreetingPlugin => $resolver->instantiate(GreetingPlugin::class))->toThrow(ArgumentCountError::class, 'Too few arguments');
});

it('refuses to make a plugin no service registers, naming how to register it', function (): void {
    expect(fn (): UnregisteredPlugin => UnregisteredPlugin::make())->toThrow(
        LogicException::class,
        sprintf('The plugin class "%s" is not a registered service, so make() cannot build it with its services.', UnregisteredPlugin::class),
    );
});

it('refuses get() without a panel outside a panel request, naming the explicit form', function (): void {
    $command = new CommandTester($this::getContainer()->get('console.command_loader')->get('fixtures:panels:greeting'));

    expect(fn (): int => $command->execute(['subject' => 'greeting']))->toThrow(
        LogicException::class,
        sprintf('%1$s::get() found no current panel: it runs outside a panel request here (a console command, a live component of the application\'s own, a test\'s mount): pass the panel, %1$s::get($panel).', GreetingPlugin::class),
    );
});

it('refuses get() without a panel while the panels are being built, naming the explicit form', function (): void {
    $this::getContainer()->get(BuildTimeRead::class)->reads = BuildTimeRead::PLUGIN_GET;

    expect(fn (): array => $this::getContainer()->get(PanelRegistry::class)->all())->toThrow(
        LogicException::class,
        sprintf('%1$s::get() was called without a panel while the panels are being built, in a provider\'s panel() or a plugin\'s register(), when no panel can be current yet: pass the panel, %1$s::get($panel).', GreetingPlugin::class),
    );
});

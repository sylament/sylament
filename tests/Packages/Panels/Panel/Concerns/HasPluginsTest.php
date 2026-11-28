<?php

declare(strict_types=1);

use Sylament\Panels\Panel;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\Plugins\GreetingPlugin;

it('refuses a plugin id the panel already holds before the second plugin registers anything', function (): void {
    $panel = Panel::make()->id('panel-twice')->plugin($first = GreetingPlugin::make());

    expect(fn (): Panel => $panel->plugin(GreetingPlugin::make()))->toThrow(
        LogicException::class,
        sprintf('A plugin with the id [greeting] is already registered for panel [panel-twice] (%s); register each plugin once.', GreetingPlugin::class),
    )
        ->and($panel->getPlugins())->toBe(['greeting' => $first])
        ->and($panel->getRenderHooks()[PanelsRenderHook::BODY_START][''])->toHaveCount(1);
});

it('refuses an id no plugin of the panel holds', function (): void {
    expect(fn (): object => Panel::make()->id('panel-pluginless')->getPlugin('greeting'))->toThrow(
        LogicException::class,
        'Plugin [greeting] is not registered for panel [panel-pluginless].',
    );
});

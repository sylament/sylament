<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tests\Fixtures\Actions\RenderActionHost;
use Sylament\Tests\Fixtures\Actions\RenderNamedActionHost;
use Sylament\Tests\Fixtures\Actions\Selectors;
use Twig\Error\RuntimeError;

describe('sy_render_action()', function (): void {
    it('renders the trigger of the action the surrounding host resolves', function (): void {
        expect($this->createLiveComponent(RenderActionHost::class)->render()->crawler()->filter('[data-slot="plain"]'))
            ->toContainButtons(Selectors::TRIGGER . Selectors::LIVE_CLICK . Selectors::liveParameter('name', 'delete'), ['Delete']);
    });

    it('throws for a name the host does not resolve', function (): void {
        expect(fn() => $this->createLiveComponent(RenderNamedActionHost::class, ['actionName' => 'missing'])->render())
            ->toThrow(RuntimeError::class, RenderNamedActionHost::class . ' has no action [missing] to render.');
    });

    it('renders nothing for a hidden action', function (): void {
        $render = $this->createLiveComponent(RenderActionHost::class)->render()->crawler();

        expect($render->filter('[data-slot="plain"] ' . Selectors::TRIGGER))->toHaveCount(1)
            ->and($render->filter('[data-slot="hidden"]'))->toHaveCount(1)
            ->and($render->filter('[data-slot="hidden"] ' . Selectors::TRIGGER))->toHaveCount(0);
    });

    it('throws for a button whose method makes it under another name, since its click mounts nothing', function (): void {
        expect(fn() => $this->createLiveComponent(RenderNamedActionHost::class, ['actionName' => 'disguised'])->render())
            ->toThrow(RuntimeError::class, 'The [disguised] action of ' . RenderNamedActionHost::class . ' is made as [remove], so a click on it mounts nothing. Give make() the name [disguised].');
    });

    it('renders a link whose method makes it under another name, as Filament does', function (): void {
        expect($this->createLiveComponent(RenderNamedActionHost::class, ['actionName' => 'linked'])->render()->crawler()->filter('a' . Selectors::TRIGGER))
            ->toHaveCount(1);
    });

    it('throws for a link that asks for a confirmation it can never show', function (): void {
        expect(fn() => $this->createLiveComponent(RenderNamedActionHost::class, ['actionName' => 'confirmed'])->render())
            ->toThrow(RuntimeError::class, 'The action [confirmed] has a url(), so its requiresConfirmation() never shows: a link navigates without opening a modal. Drop requiresConfirmation(), or drop url() and redirect after the confirmation with successRedirectUrl().');
    });

    it('renders a button, not a link, when the confirming link opens a modal of its own', function (): void {
        $render = $this->createLiveComponent(RenderNamedActionHost::class, ['actionName' => 'modal'])->render()->crawler();

        expect($render->filter('button' . Selectors::TRIGGER))->toHaveCount(1)
            ->and($render->filter('a[href]'))->toHaveCount(0);
    });

    it('renders the link when a configureUsing() closure, not the developer, asks for the confirmation', function (): void {
        $render = Action::configureUsing(
            static fn(Action $action): Action => $action->requiresConfirmation(),
            during: fn() => $this->createLiveComponent(RenderNamedActionHost::class, ['actionName' => 'linked'])->render()->crawler(),
        );

        expect($render->filter('a[href="/somewhere"]' . Selectors::TRIGGER))->toHaveCount(1);
    });

    it("mounts the trigger with the arguments it binds, leaving the host's own action without them", function (): void {
        $render = $this->createLiveComponent(RenderActionHost::class)->render()->crawler();

        expect($render->filter('[data-slot="bound"]'))->toContainElement(Selectors::LIVE_CLICK . Selectors::liveParameter('name', 'delete') . Selectors::liveParameter('arguments', '{"id":5}'), 'Delete')
            ->and($render->filter('[data-slot="plain"] ' . Selectors::TRIGGER))->toHaveCount(1)
            ->and($render->filter('[data-slot="plain"] ' . Selectors::liveParameter('arguments')))->toHaveCount(0);
    });

    it('checks visibility after binding, so a visibility closure reads the bound arguments', function (): void {
        $render = $this->createLiveComponent(RenderActionHost::class)->render()->crawler();

        expect($render->filter('[data-slot="scoped-bound"]'))->toContainButtons(Selectors::TRIGGER, ['Scoped'])
            ->and($render->filter('[data-slot="scoped"]'))->toHaveCount(1)
            ->and($render->filter('[data-slot="scoped"] ' . Selectors::TRIGGER))->toHaveCount(0);
    });

    it('refuses a template whose this is no actions host', function (): void {
        expect(fn() => $this::getContainer()->get('twig')->createTemplate("{{ sy_render_action('delete') }}")->render([]))
            ->toThrow(RuntimeError::class, 'Component must be an instance of Sylament\Actions\Contracts\InteractsWithActions');
    });
});

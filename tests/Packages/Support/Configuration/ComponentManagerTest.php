<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Html;
use Sylament\Support\Components\ViewComponent;
use Sylament\Support\Configuration\ComponentManager;
use Sylament\Tests\Fixtures\Schemas\SetUpHtml;

it('applies a during: registration to that call alone and returns its result, removing it even when the call throws', function (): void {
    $configure = fn(Html $html): Html => $html->content('<p>Configured</p>');

    $made = Html::configureUsing($configure, during: fn(): Html => Html::make('<p>Made</p>'));

    expect(fn(): mixed => Html::configureUsing($configure, during: fn(): never => throw new RuntimeException('The call failed.')))
        ->toThrow(RuntimeException::class, 'The call failed.')
        ->and($this->renderSchemaComponent($made))->toContainElement('p', 'Configured')
        ->and($this->renderSchemaComponent(Html::make('<p>Made</p>')))->toContainElement('p', 'Made');
});

it('configures root class first, setUp() at the class declaring it and each class after its closures, important closures last', function (): void {
    $append = fn(string $step): Closure => fn(Html $html): Html => $html->content("{$html->getContent()} {$step}");

    ViewComponent::configureUsing($append('important'), isImportant: true);
    Html::configureUsing($append('html'));
    Component::configureUsing($append('schema-component'));
    ViewComponent::configureUsing($append('view-component'));
    SetUpHtml::configureUsing($append('subclass'));

    expect($this->renderViewComponent(SetUpHtml::make('made'))->text())->toBe('made view-component schema-component html setUp subclass important');
});

it('resolves the booted manager, and creates one when none is booted', function (): void {
    $booted = $this::getContainer()->get(ComponentManager::class);

    expect(ComponentManager::resolve())->toBe($booted);

    ComponentManager::unsetInstance();
    $created = ComponentManager::resolve();

    expect($created)->not->toBe($booted)
        ->and(ComponentManager::resolve())->toBe($created);
});

it('runs request closures after the base closures of the same class, and important ones last', function (): void {
    $append = fn(string $step): Closure => fn(Html $html): Html => $html->content("{$html->getContent()} {$step}");
    $manager = $this::getContainer()->get(ComponentManager::class);

    SetUpHtml::configureUsing($append('subclass'));
    $manager->withinRequest(function () use ($append): void {
        ViewComponent::configureUsing($append('request-view-component'));
        SetUpHtml::configureUsing($append('request-subclass'));
        ViewComponent::configureUsing($append('request-important'), isImportant: true);
        Html::configureUsing($append('request-html-important'), isImportant: true);
    });
    Html::configureUsing($append('html-important'), isImportant: true);
    ViewComponent::configureUsing($append('view-component'));

    expect($this->renderViewComponent(SetUpHtml::make('made'))->text())
        ->toBe('made view-component request-view-component setUp subclass request-subclass request-important html-important request-html-important');
});

it('forgets request registrations on reset and keeps base ones', function (): void {
    $append = fn(string $step): Closure => fn(Html $html): Html => $html->content("{$html->getContent()} {$step}");
    $manager = $this::getContainer()->get(ComponentManager::class);

    Html::configureUsing($append('base'));
    $manager->withinRequest(function () use ($append): void {
        Html::configureUsing($append('request'));
        Html::configureUsing($append('request-important'), isImportant: true);
    });

    expect($this->renderViewComponent(Html::make('made'))->text())->toBe('made base request request-important');

    $manager->reset();

    expect($this->renderViewComponent(Html::make('made'))->text())->toBe('made base');
});

it('puts the base registrations back at its checkpoint and empties the request layer', function (): void {
    $append = fn(string $step): Closure => fn(Html $html): Html => $html->content("{$html->getContent()} {$step}");
    $manager = $this::getContainer()->get(ComponentManager::class);

    Html::configureUsing($append('base'));
    $restore = $manager->checkpoint();
    Html::configureUsing($append('later'));
    $manager->withinRequest(fn(): mixed => Html::configureUsing($append('request')));

    expect($this->renderViewComponent(Html::make('made'))->text())->toBe('made base later request');

    $restore();

    expect($this->renderViewComponent(Html::make('made'))->text())->toBe('made base');
});

it('leaves a request registration made after its checkpoint restore to a remover from before it', function (): void {
    $append = fn(string $step): Closure => fn(Html $html): Html => $html->content("{$html->getContent()} {$step}");
    $manager = $this::getContainer()->get(ComponentManager::class);

    $restore = $manager->checkpoint();
    $remove = $manager->withinRequest(fn(): mixed => Html::configureUsing($append('before')));
    $restore();
    $manager->withinRequest(fn(): mixed => Html::configureUsing($append('after')));

    $remove();

    expect($this->renderViewComponent(Html::make('made'))->text())->toBe('made after');
});

it('removes a request registration through the closure it returns', function (): void {
    $append = fn(string $step): Closure => fn(Html $html): Html => $html->content("{$html->getContent()} {$step}");
    $manager = $this::getContainer()->get(ComponentManager::class);

    Html::configureUsing($append('base'));
    $remove = $manager->withinRequest(fn(): mixed => Html::configureUsing($append('request')));
    $made = $manager->withinRequest(fn(): mixed => Html::configureUsing($append('during'), during: fn(): Html => Html::make('made')));

    expect($this->renderViewComponent($made)->text())->toBe('made base request during');

    $remove();

    expect($this->renderViewComponent(Html::make('made'))->text())->toBe('made base');
});

it('keeps a later request registration when an earlier request remover runs after reset', function (): void {
    $append = fn(string $step): Closure => fn(Html $html): Html => $html->content("{$html->getContent()} {$step}");
    $manager = $this::getContainer()->get(ComponentManager::class);

    $remove = $manager->withinRequest(fn(): mixed => Html::configureUsing($append('earlier')));
    $manager->reset();
    $manager->withinRequest(fn(): mixed => Html::configureUsing($append('later')));

    $remove();

    expect($this->renderViewComponent(Html::make('made'))->text())->toBe('made later');
});

<?php

declare(strict_types=1);

use ReflectionMethod;
use Sylament\Schemas\Components\Html;
use Sylament\Support\Components\Component;
use Sylament\Tests\Fixtures\Schemas\EnvironmentHtml;

it('makes a new instance on every make()', function (): void {
    $first = Html::make('<p>First</p>');
    $second = Html::make('<p>Second</p>');

    expect($first)->not->toBe($second)
        ->and($this->renderSchemaComponent($first))->toContainElement('p', 'First')
        ->and($this->renderSchemaComponent($second))->toContainElement('p', 'Second');
});

it('autowires the constructor of a subclass registered as a service', function (): void {
    expect($this->renderSchemaComponent(EnvironmentHtml::make(null)))->toContainElement('p', 'Built in the test environment');
});

it('refuses to make an unregistered subclass after boot', function (): void {
    $unregistered = new class extends Html {};

    expect(fn(): Html => $unregistered::make('<p>Greeting</p>'))->toThrow(LogicException::class, 'is not a registered service');
});

it("sets make()'s argument before configure() runs, so a configureUsing() closure reads it", function (): void {
    Html::configureUsing(fn(Html $html): Html => $html->content("<p>{$html->getContent()}, configured</p>"));

    expect($this->renderSchemaComponent(Html::make('Made')))->toContainElement('p', 'Made, configured');
});

it('promises newInstance() as a seam an application make() calls', function (): void {
    $method = new ReflectionMethod(Component::class, 'newInstance');

    expect($method->isProtected())->toBeTrue()
        ->and($method->isStatic())->toBeTrue()
        ->and((string) $method->getDocComment())->not->toContain('@internal');
});

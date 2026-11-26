<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Html;
use Sylament\Support\DependencyInjection\ComponentResolver;
use Sylament\Tests\Fixtures\Schemas\EnvironmentHtml;

it('builds with new before boot', function (): void {
    $resolver = new ComponentResolver();

    expect($this->renderSchemaComponent($resolver->instantiate(Html::class)->content('<p>Built</p>')))->toContainElement('p', 'Built')
        ->and(fn (): EnvironmentHtml => $resolver->instantiate(EnvironmentHtml::class))->toThrow(ArgumentCountError::class, 'Too few arguments');
});

it('refuses an unregistered class once it holds a locator', function (): void {
    $unregistered = new class extends Html {};

    expect(fn (): Html => ComponentResolver::resolve()->instantiate($unregistered::class))
        ->toThrow(LogicException::class, sprintf('The component class "%s" is not a registered service', $unregistered::class))
        ->and(fn (): Html => ComponentResolver::resolve()->instantiate($unregistered::class))->toThrow(LogicException::class, '->autowire()->autoconfigure()');
});

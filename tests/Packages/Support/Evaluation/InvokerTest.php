<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Html;
use Sylament\Support\DependencyInjection\StaticInstanceRegistry;
use Sylament\Support\Evaluation\ClosureParameter;
use Sylament\Support\Evaluation\Invoker;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Support\Greeter;
use Sylament\Tests\Fixtures\Support\Icons\Icon;
use Sylament\Tests\Fixtures\Support\PrivateGreeter;
use Sylament\Tests\Fixtures\Support\SignedUrlGenerator;

it('fills a closure parameter from the first source that has it', function (Closure $closure, array $named, array $typed, ?Closure $resolve, mixed $result): void {
    expect($this::getContainer()->get(Invoker::class)->call($closure, $named, $typed, $resolve))->toBe($result);
})->with([
    'a named injection, over a typed one' => [
        fn (DateTimeImmutable $date): string => $date->format('Y'),
        ['date' => new DateTimeImmutable('2001-01-01')],
        [DateTimeImmutable::class => new DateTimeImmutable('2002-01-01')],
        null,
        '2001',
    ],
    'a named injection that is a closure, called' => [fn (string $value): string => $value, ['value' => fn (): string => 'called'], [], null, 'called'],
    'a typed injection, over the resolver' => [
        fn (DateTimeImmutable $date): string => $date->format('Y'),
        [],
        [DateTimeImmutable::class => new DateTimeImmutable('2002-01-01')],
        fn (): ClosureParameter => ClosureParameter::make(new DateTimeImmutable('2003-01-01')),
        '2002',
    ],
    'the resolver, a resolved null over the default' => [fn (?string $value = 'default'): string => $value ?? 'resolved null', [], [], fn (): ClosureParameter => ClosureParameter::make(null), 'resolved null'],
    'the default, for a class the container lacks' => [fn (DateTimeImmutable $date = new DateTimeImmutable('2004-01-01')): string => $date->format('Y'), [], [], null, '2004'],
    'nothing, for a variadic without an explicit injection' => [fn (string ...$values): string => implode(',', $values) ?: 'nothing', [], [], null, 'nothing'],
    'an explicit injection, for a variadic' => [fn (string ...$values): string => implode(',', $values), ['values' => 'given'], [], null, 'given'],
]);

it('fills a parameter typed self from the injection typed as the class the closure is declared in', function (): void {
    $html = Html::make('<p>Kept</p>');
    $closure = Closure::bind(static fn (self $owner): object => $owner, null, Html::class);

    expect($this::getContainer()->get(Invoker::class)->call($closure, typedInjections: [Html::class => $html]))->toBe($html);
});

it('throws naming the parameter no source fills, and the class the closure was evaluated for', function (): void {
    $invoker = $this::getContainer()->get(Invoker::class);
    $closure = fn (DateTimeImmutable $date): DateTimeImmutable => $date;

    expect(fn (): mixed => $invoker->call($closure))->toThrow(RuntimeException::class, 'Cannot resolve parameter DateTimeImmutable $date')
        ->and(fn (): mixed => $invoker->call(fn (string $value): string => $value))->toThrow(RuntimeException::class, 'Cannot resolve parameter $value')
        ->and(fn (): mixed => $invoker->call($closure, context: Html::class))
        ->toThrow(RuntimeException::class, 'An attempt was made to evaluate a closure for [Sylament\Schemas\Components\Html], but [$date] was unresolvable.');
});

it('refuses a closure typed as a private service, naming the constructor route', function (Closure $closure, string $parameter): void {
    expect(fn (): mixed => $this::getContainer()->get(Invoker::class)->call($closure, context: Html::class))->toThrow(
        LogicException::class,
        "The closure for [Sylament\\Schemas\\Components\\Html] asks for {$parameter}, a private service; closures resolve only public services: inject it into the constructor of the class that defines the closure and use it through \$this there.",
    );
})->with([
    'an aliased interface, required' => [fn (Greeter $greeter): string => $greeter->greet(), Greeter::class . ' $greeter'],
    'an aliased interface, nullable' => [fn (?Greeter $greeter): string => $greeter?->greet() ?? 'null', Greeter::class . ' $greeter'],
    'an aliased interface, defaulted' => [fn (Greeter $greeter = new PrivateGreeter()): string => $greeter->greet(), Greeter::class . ' $greeter'],
    'a private service the container keeps' => [fn (?HookLog $log): string => $log instanceof HookLog ? 'log' : 'null', HookLog::class . ' $log'],
]);

it('passes null to a nullable parameter typed as a class no service names', function (Closure $closure): void {
    expect($this::getContainer()->get(Invoker::class)->call($closure))->toBe('null');
})->with([
    'a class the container never registered' => [fn (?DateTimeImmutable $date): string => $date?->format('Y') ?? 'null'],
    'an enum' => [fn (?Icon $icon): string => $icon?->value ?? 'null'],
    'a class the glob registered and nothing uses' => [fn (?SignedUrlGenerator $generator): string => $generator instanceof SignedUrlGenerator ? 'generator' : 'null'],
]);

it('passes null to a nullable parameter typed as an entity the glob registers, as on a form with no record', function (): void {
    $this::bootKernel(['environment' => 'registered_entities']);

    expect($this::getContainer()->get(Invoker::class)->call(fn (?Article $article): string => $article instanceof Article ? 'article' : 'null', context: Html::class))->toBe('null');
});

it('passes null to a nullable parameter typed as a component class', function (): void {
    expect($this::getContainer()->get(Invoker::class)->call(fn (?Html $html): string => $html instanceof Html ? 'component' : 'null'))->toBe('null');
});

it('resolves a public service as before', function (): void {
    $container = $this::getContainer();

    expect($container->get(Invoker::class)->call(fn (StaticInstanceRegistry $registry): StaticInstanceRegistry => $registry))->toBe($container->get(StaticInstanceRegistry::class));
});

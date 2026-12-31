<?php

declare(strict_types=1);

namespace Sylament\Schemas\State;

use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use LogicException;
use ReflectionEnum;
use Stringable;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Symfony\Component\PropertyAccess\Exception\NoSuchPropertyException;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

class Get
{
    protected bool $shouldSkipComponentsChildSchemasWhileSearching = true;

    public function __construct(
        protected readonly Component $component,
    ) {}

    public function __invoke(string|Component $path = '', bool $isAbsolute = false): mixed
    {
        $path = $this->component->resolveRelativeStatePath($path, $isAbsolute);

        $component = ($this->component->getStatePath() === $path)
            ? $this->component
            : $this->component->getRootContainer()->getComponentByStatePath(
                $path,
                $this->shouldSkipComponentsChildSchemasWhileSearching ? [$this->component] : [],
            );

        return $component instanceof Component
            ? $component->getState()
            : $this->getFromLiveComponent($path);
    }

    /**
     * The host's value at a path no component names. A component that declares no validation constraints may sit on a
     * host without the property, or on none, so it reads null there.
     */
    private function getFromLiveComponent(string $path): mixed
    {
        $isField = $this->component instanceof HasValidationConstraints;

        if (! $isField && ! $this->component->getLiveComponentOrNull() instanceof InteractsWithSchemas) {
            return null;
        }

        $root = $this->component->getRootContainer();
        $rootStatePath = (string) $root->getStatePath();
        $rootState = $root->getRawState();

        // While a schema is read off a record, the state its closures ask for is not in the host yet.
        if ($rootStatePath !== '' && str_starts_with($path, "{$rootStatePath}.")) {
            return $this->component->getPropertyAccessor()->getFromArray($rootState, mb_substr($path, mb_strlen($rootStatePath) + 1));
        }

        if ($path === $rootStatePath && $rootState !== []) {
            return $rootState;
        }

        if ($rootStatePath === '' && array_key_exists(explode('.', $path, 2)[0], $rootState)) {
            return $this->component->getPropertyAccessor()->getFromArray($rootState, $path);
        }

        try {
            return $this->component->getPropertyAccessor()->get($this->component->getLiveComponent(), $path);
        } catch (NoSuchPropertyException $exception) {
            return $isField ? throw $exception : null;
        }
    }

    /**
     * The Twig spelling of `$get('path')`: a template cannot call the object it holds, so it reads
     * `get.value('path')`.
     */
    public function value(string|Component $path = '', bool $isAbsolute = false): mixed
    {
        return $this($path, $isAbsolute);
    }

    /**
     * @template TNullable of bool
     *
     * @param TNullable $isNullable
     *
     * @return (TNullable is true ? ?string : string)
     */
    public function string(string $key, bool $isNullable = false, bool $isAbsolute = false): ?string
    {
        $state = $this($key, $isAbsolute);

        if ($isNullable && blank($state)) {
            return null;
        }

        return (string) $this->toScalar($key, $state);
    }

    /**
     * @template TNullable of bool
     *
     * @param TNullable $isNullable
     *
     * @return (TNullable is true ? ?int : int)
     */
    public function integer(string $key, bool $isNullable = false, bool $isAbsolute = false): ?int
    {
        $state = $this($key, $isAbsolute);

        if ($isNullable && blank($state)) {
            return null;
        }

        return (int) $this->toScalar($key, $state);
    }

    /**
     * @template TNullable of bool
     *
     * @param TNullable $isNullable
     *
     * @return (TNullable is true ? ?float : float)
     */
    public function float(string $key, bool $isNullable = false, bool $isAbsolute = false): ?float
    {
        $state = $this($key, $isAbsolute);

        if ($isNullable && blank($state)) {
            return null;
        }

        return (float) $this->toScalar($key, $state);
    }

    /**
     * @template TNullable of bool
     *
     * @param TNullable $isNullable
     *
     * @return (TNullable is true ? ?bool : bool)
     */
    public function boolean(string $key, bool $isNullable = false, bool $isAbsolute = false): ?bool
    {
        $state = $this($key, $isAbsolute);

        if ($isNullable && blank($state)) {
            return null;
        }

        return (bool) $state;
    }

    /**
     * @template TNullable of bool
     *
     * @param TNullable $isNullable
     *
     * @return (TNullable is true ? ?array<mixed, mixed> : array<mixed, mixed>)
     */
    public function array(string $key, bool $isNullable = false, bool $isAbsolute = false): ?array
    {
        $state = $this($key, $isAbsolute);

        if ($isNullable && (!is_array($state))) {
            return null;
        }

        return (array) ($state ?? []);
    }

    /**
     * @template TNullable of bool
     *
     * @param TNullable $isNullable
     *
     * @return (TNullable is true ? ?DateTimeImmutable : DateTimeImmutable)
     */
    public function date(string $key, bool $isNullable = false, bool $isAbsolute = false): ?DateTimeImmutable
    {
        $state = $this($key, $isAbsolute);

        if ($isNullable && blank($state)) {
            return null;
        }

        return match (true) {
            $state instanceof DateTimeInterface => DateTimeImmutable::createFromInterface($state),
            is_string($state) => new DateTimeImmutable($state),
            $state === null => new DateTimeImmutable(),
            default => throw new LogicException(sprintf('The state at [%s] must be a date or a parseable string; %s given.', $key, get_debug_type($state))),
        };
    }

    /**
     * @template T of BackedEnum
     * @template TNullable of bool
     *
     * @param class-string<T> $enumClass
     * @param TNullable $isNullable
     *
     * @return (TNullable is true ? T|null : T)
     */
    public function enum(string $key, string $enumClass, bool $isNullable = false, bool $isAbsolute = false): ?BackedEnum
    {
        $state = $this($key, $isAbsolute);

        if ($isNullable && blank($state)) {
            return null;
        }

        if ($state === null) {
            return null;
        }

        if ($state instanceof BackedEnum) {
            return $state;
        }

        if (!is_int($state) && !is_string($state)) {
            throw new LogicException(sprintf('The state at [%s] must be a backing value of [%s]; %s given.', $key, $enumClass, get_debug_type($state)));
        }

        $backingType = (string) new ReflectionEnum($enumClass)->getBackingType();

        if (is_int($state) && ($backingType === 'string')) {
            $state = (string) $state;
        }

        if (is_string($state) && ($backingType === 'int')) {
            // FILTER_VALIDATE_INT's grammar: an optional sign and decimal digits with no leading zero, surrounding whitespace allowed.
            $state = filter_var($state, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? throw new LogicException(sprintf('The state at [%s] must be a backing value of [%s]; the non-integer string [%s] given.', $key, $enumClass, $state));
        }

        return $enumClass::tryFrom($state);
    }

    public function filled(string $key, bool $isAbsolute = false): bool
    {
        return filled($this($key, $isAbsolute));
    }

    public function blank(string $key, bool $isAbsolute = false): bool
    {
        return blank($this($key, $isAbsolute));
    }

    public function skipComponentsChildSchemasWhileSearching(bool $condition = true): static
    {
        $this->shouldSkipComponentsChildSchemasWhileSearching = $condition;

        return $this;
    }

    /**
     * @internal
     */
    protected function toScalar(string $key, mixed $state): string|int|float|bool|null
    {
        if (is_scalar($state) || ($state === null)) {
            return $state;
        }

        if ($state instanceof Stringable) {
            return (string) $state;
        }

        throw new LogicException(sprintf('The state at [%s] must be a scalar; %s given.', $key, get_debug_type($state)));
    }
}

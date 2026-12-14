<?php

declare(strict_types=1);

namespace Sylament\Panels\Concerns;

use LogicException;
use ReflectionProperty;
use ReflectionType;

/**
 * @internal the guard of the static setters on a page and a resource: PHP resolves `static::$…` to the nearest class that
 * declares the property, so a setter called on a class that does not declare it would write the ancestor's slot and move
 * every class sharing it
 */
trait RefusesUndeclaredStatics
{
    /**
     * @internal
     *
     * @throws LogicException when static::class inherits the static from an ancestor instead of declaring it
     */
    protected static function assertDeclaresStatic(string $property, string $setter): void
    {
        $reflection = new ReflectionProperty(static::class, $property);
        $declaring = $reflection->getDeclaringClass()->getName();

        if ($declaring === static::class) {
            return;
        }

        $type = $reflection->getType();
        $declaration = implode(' ', array_filter([
            $reflection->isPublic() ? 'public' : 'protected',
            'static',
            $type instanceof ReflectionType ? (string) $type : null,
            '$' . $property,
        ]));

        throw new LogicException(sprintf('%s::%s() would write %s::$%s and move every class sharing it; declare `%s` on %s.', static::class, $setter, $declaring, $property, $declaration, static::class));
    }
}

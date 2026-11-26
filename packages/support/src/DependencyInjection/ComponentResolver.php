<?php

declare(strict_types=1);

namespace Sylament\Support\DependencyInjection;

use LogicException;
use Psr\Container\ContainerInterface;
use Sylament\Support\Components\Component;
use Sylament\Support\DependencyInjection\Concerns\HasStaticInstance;
use Sylament\Support\DependencyInjection\Contracts\StaticInstance;

/**
 * @internal
 */
final class ComponentResolver implements StaticInstance
{
    use HasStaticInstance;

    public function __construct(
        private readonly ?ContainerInterface $components = null,
    ) {
    }

    public static function resolve(): self
    {
        if (!self::$instance instanceof self) {
            self::setInstance(new self());
        }

        return self::getInstance();
    }

    /**
     * @template T of Component
     * @param class-string<T> $class
     * @return T
     */
    public function instantiate(string $class): Component
    {
        if (!$this->components instanceof ContainerInterface) {
            return new $class();
        }

        if (!$this->components->has($class)) {
            throw new LogicException(sprintf(
                'The component class "%s" is not a registered service, so make() cannot build it with its services. Register it, for example with $services->load(\'App\\\\Components\\\\\', \'../src/Components/\')->autowire()->autoconfigure() in config/services.php.',
                $class,
            ));
        }

        $component = $this->components->get($class);

        assert($component instanceof $class);

        return $component;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Support\Configuration;

use Closure;
use ReflectionMethod;
use Sylament\Support\Components\Component;
use Sylament\Support\DependencyInjection\Concerns\HasStaticInstance;
use Sylament\Support\DependencyInjection\Contracts\StaticInstance;
use Symfony\Contracts\Service\ResetInterface;

class ComponentManager implements ResetInterface, StaticInstance
{
    use HasStaticInstance;

    /**
     * @var array<class-string, array<int, Closure>>
     */
    protected array $configurations = [];

    /**
     * @var array<class-string, array<int, Closure>>
     */
    protected array $importantConfigurations = [];

    /**
     * @var array<class-string, array<class-string>>
     */
    protected array $configureClassHierarchyCache = [];

    /**
     * @var array<class-string, class-string>
     */
    protected array $setUpMethodClassCache = [];

    /**
     * @var array<class-string, array<int, Closure>>
     */
    private array $requestConfigurations = [];

    /**
     * @var array<class-string, array<int, Closure>>
     */
    private array $requestImportantConfigurations = [];

    private bool $isWithinRequest = false;

    private int $requestLayerResets = 0;

    final public function __construct() {}

    public static function resolve(): static
    {
        if (!self::$instance instanceof static) {
            static::setInstance(new static());
        }

        return static::getInstance();
    }

    /**
     * Runs `$callback` with every `configureUsing()` call it makes landing in the request layer, which `reset()` clears.
     *
     * @internal
     */
    public function withinRequest(Closure $callback): mixed
    {
        $wasWithinRequest = $this->isWithinRequest;
        $this->isWithinRequest = true;

        try {
            return $callback();
        } finally {
            $this->isWithinRequest = $wasWithinRequest;
        }
    }

    /**
     * Returns a closure that puts the base registrations made so far back and empties the request layer, dropping every registration made after this call.
     *
     * @internal
     */
    public function checkpoint(): Closure
    {
        $configurations = $this->configurations;
        $importantConfigurations = $this->importantConfigurations;

        return function () use ($configurations, $importantConfigurations): void {
            $this->configurations = $configurations;
            $this->importantConfigurations = $importantConfigurations;
            $this->requestConfigurations = [];
            $this->requestImportantConfigurations = [];
            $this->requestLayerResets++;
        };
    }

    /**
     * Clears the request layer; `kernel.reset` calls it before each main request after a worker's first.
     *
     * @internal
     */
    public function reset(): void
    {
        $this->requestConfigurations = [];
        $this->requestImportantConfigurations = [];
        $this->requestLayerResets++;
    }

    /**
     * Returns a closure that removes the registration, or, when `$during` is given,
     * `$during()`'s own result.
     *
     * @param class-string $component
     */
    public function configureUsing(string $component, Closure $modifyUsing, ?Closure $during = null, bool $isImportant = false): mixed
    {
        $isWithinRequest = $this->isWithinRequest;
        $configurations = &$this->getLayer($isWithinRequest, $isImportant);

        $configurations[$component] ??= [];
        $configurations[$component][] = $modifyUsing;

        if (!$during instanceof Closure) {
            $configurationKey = array_key_last($configurations[$component]);
            $requestLayerResets = $this->requestLayerResets;

            return function () use ($component, $configurationKey, $isWithinRequest, $isImportant, $requestLayerResets): void {
                if ($isWithinRequest && $requestLayerResets !== $this->requestLayerResets) {
                    return;
                }

                $configurations = &$this->getLayer($isWithinRequest, $isImportant);

                unset($configurations[$component][$configurationKey]);
            };
        }

        try {
            return $during();
        } finally {
            array_pop($configurations[$component]);
        }
    }

    public function configure(Component $component, Closure $setUp): void
    {
        $componentClass = $component::class;

        $classesToConfigure = $this->configureClassHierarchyCache[$componentClass]
            ??= [...array_reverse(class_parents($component)), $componentClass];

        $setUpMethodClass = $this->setUpMethodClassCache[$componentClass]
            ??= new ReflectionMethod($component, 'setUp')->getDeclaringClass()->getName();

        foreach ($classesToConfigure as $classToConfigure) {
            if ($classToConfigure === $setUpMethodClass) {
                $setUp();
            }

            foreach ([...$this->configurations[$classToConfigure] ?? [], ...$this->requestConfigurations[$classToConfigure] ?? []] as $configure) {
                $configure($component);
            }
        }

        foreach ($classesToConfigure as $classToConfigure) {
            foreach ([...$this->importantConfigurations[$classToConfigure] ?? [], ...$this->requestImportantConfigurations[$classToConfigure] ?? []] as $configure) {
                $configure($component);
            }
        }
    }

    /**
     * @return array<class-string, array<int, Closure>>
     */
    private function &getLayer(bool $isWithinRequest, bool $isImportant): array
    {
        if ($isWithinRequest) {
            if ($isImportant) {
                return $this->requestImportantConfigurations;
            }

            return $this->requestConfigurations;
        }

        if ($isImportant) {
            return $this->importantConfigurations;
        }

        return $this->configurations;
    }
}

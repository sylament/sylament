<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Hosts an action example and its modal form: renders the action its file returns, and
 * resolves it by name on every request, since no `<name>Action()` method declares it.
 */
#[AsLiveComponent(name: 'Docs:ActionExample', template: '@Docs/host/ActionExample.html.twig')]
class ActionExample implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions {
        getAction as private getDeclaredAction;
    }
    use HasSchemas;
    use KeepsWrites;

    /**
     * The example's name relative to the source root, never its absolute path, which the
     * page would publish.
     */
    #[LiveProp]
    public string $example = '';

    private ?Action $exampleAction = null;

    public function __construct(
        #[Autowire(param: 'sylament_docs.source_root')]
        private readonly string $sourceRoot,
    ) {}

    /**
     * Only the mounted action's form; the host declares none of its own.
     */
    public function schemas(): array
    {
        return [];
    }

    public function getAction(string $name): ?Action
    {
        $action = $this->getExampleAction();

        return $action->getName() === $name ? $this->cacheAction($action) : $this->getDeclaredAction($name);
    }

    /**
     * A clone of the file's action, made once per host: the file's own instance is memoised
     * for the whole compile, and the host binds the action it renders to itself.
     */
    public function getExampleAction(): Action
    {
        if ($this->exampleAction instanceof Action) {
            return $this->exampleAction;
        }

        $action = ExampleClassLoader::requireOnce("{$this->sourceRoot}/{$this->example}.php", $this->sourceRoot);

        if (! $action instanceof Action) {
            throw new LogicException(sprintf('The action example %s returns %s, not an action.', $this->example, get_debug_type($action)));
        }

        return $this->exampleAction = $action->getClone();
    }
}

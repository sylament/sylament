<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use LogicException;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * Hosts a schema example as a live form: the components its file returns, bound to `data`,
 * validated by `submit()` when the example asks for a submit button.
 */
#[AsLiveComponent(name: 'Docs:SchemaExample', template: '@Docs/host/SchemaExample.html.twig')]
final class SchemaExample implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas {
        getSchema as private getDeclaredSchema;
    }

    /**
     * The example's name relative to the source root, never its absolute path, which the
     * page would publish.
     */
    #[LiveProp]
    public string $example = '';

    /**
     * Unique on the page: the schema's key, which the fields' ids derive from.
     */
    #[LiveProp]
    public string $key = '';

    #[LiveProp]
    public bool $submit = false;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function __construct(
        #[Autowire(param: 'sylament_docs.source_root')]
        private readonly string $sourceRoot,
    ) {
    }

    /**
     * Fills the form once its props are set, which gives `data` the key of every field: the
     * browser only sets a model its props hold, so a host that mounts with an empty `data`
     * throws on the first keystroke.
     */
    #[PostMount]
    public function fillForm(): void
    {
        $this->getSchema('form')->fill();
    }

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        $value = ExampleClassLoader::requireOnce("{$this->sourceRoot}/{$this->example}.php", $this->sourceRoot);
        $components = [];

        // The file's components are memoised for the whole compile, so each host binds clones:
        // a component caches the key of the first schema it renders in.
        foreach (is_array($value) ? $value : [$value] as $component) {
            if (! $component instanceof Component) {
                throw new LogicException(sprintf('The schema example %s returns no schema components.', $this->example));
            }

            $components[] = $component->getClone();
        }

        return $schema->statePath('data')->components($components);
    }

    public function getSchema(string $name = 'schema'): Schema
    {
        $schema = $this->getDeclaredSchema($name);

        return $this->key === '' ? $schema : $schema->key($this->key);
    }

    #[LiveAction]
    public function submit(): void
    {
        $this->validateSchema($this->getSchema('form'));
    }
}

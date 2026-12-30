<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\BaseFileUpload;
use Sylament\Infolists\Components\Entry;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * Hosts a schema example as a live form: the components its file returns, bound to `data`,
 * with their actions mounted and their modals opened over the page, or the `form()` of the
 * resource a resource example returns the name of, bound to the resource's record class. When the
 * example asks for a submit button, `submit()` reads the form's state as an application does, and
 * the response prints it.
 */
#[AsLiveComponent(name: 'Docs:SchemaExample', template: '@Docs/host/SchemaExample.html.twig')]
class SchemaExample implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas {
        getSchema as private getDeclaredSchema;
        resolveSchemaByName as private resolveDeclaredSchemaByName;
    }
    use KeepsWrites;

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
     * The fixture entity the form is bound to, by its short name (`Post`), or none: its class,
     * as a form that creates one is, or its first record by key where the example holds an
     * entry, which shows nothing without a record.
     */
    #[LiveProp]
    public string $record = '';

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    /**
     * What the last valid submit's `getState()` returned, printed; no `LiveProp`, so only that
     * submit's response shows it.
     */
    public ?string $receivedState = null;

    public function __construct(
        #[Autowire(param: 'sylament_docs.source_root')]
        private readonly string $sourceRoot,
        private readonly StatePrinter $statePrinter,
        private readonly ResourceRegistry $resources,
        private readonly ManagerRegistry $managerRegistry,
    ) {}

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

    /**
     * Names the form by the example key, the first segment of every component key; `form`
     * names it too.
     */
    public function schemas(): array
    {
        return [$this->getFormName()];
    }

    public function form(Schema $schema): Schema
    {
        $value = ExampleClassLoader::requireOnce("{$this->sourceRoot}/{$this->example}.php", $this->sourceRoot);

        if (is_string($value)) {
            if (! is_subclass_of($value, Resource::class)) {
                throw new LogicException(sprintf('The schema example %s returns %s, which names no resource.', $this->example, $value));
            }

            if ($this->record !== '') {
                throw new BadRequestHttpException('A resource example binds its own record.');
            }

            $resource = $this->resources->get($value);

            return $resource->form($schema->statePath('data')->record($resource->getRecordClass()));
        }

        $components = is_array($value) ? array_values($value) : [$value];
        $schema->statePath('data')->components($this->cloneComponents($components));

        if ($this->record !== '') {
            $class = ExampleClassLoader::fixtureEntityClass($this->record) ?? throw new BadRequestHttpException('The record names no fixture entity.');

            $schema->record($this->holdsEntry($components, $class) ? FixtureRecord::first($this->managerRegistry, $class) : $class);
        }

        return $schema;
    }

    public function getSchema(string $name = 'schema'): Schema
    {
        return $this->isFormName($name) ? $this->getDeclaredSchema('form')->key($this->getFormName()) : $this->getDeclaredSchema($name);
    }

    public function resolveSchemaByName(string $name): ?Schema
    {
        return $this->isFormName($name) ? $this->getSchema($name) : $this->resolveDeclaredSchemaByName($name);
    }

    #[LiveAction]
    public function submit(): void
    {
        $schema = $this->getSchema('form');

        // `getState()` would run a file upload's dehydration hook, which stores the upload.
        if (array_any($schema->getFlatComponents(withActions: false), static fn(mixed $component): bool => $component instanceof BaseFileUpload)) {
            $this->validateSchema($schema);

            return;
        }

        $this->receivedState = $this->statePrinter->format($schema->getState());
    }

    /**
     * The file's components are memoized for the whole compile, so each host binds clones: a
     * component caches the key of the first schema it renders in.
     *
     * @param list<mixed> $components
     *
     * @return list<Component>
     */
    private function cloneComponents(array $components): array
    {
        return array_map(function (mixed $component): Component {
            if (! $component instanceof Component) {
                throw new LogicException(sprintf('The schema example %s returns no schema components.', $this->example));
            }

            return $component->getClone();
        }, $components);
    }

    /**
     * Asked of a schema of its own, since walking the hosted one would build the child schemas
     * a closure declares before the form is filled.
     *
     * @param list<mixed>  $components
     * @param class-string $class
     */
    private function holdsEntry(array $components, string $class): bool
    {
        $schema = Schema::make($this)->statePath('data')->components($this->cloneComponents($components))->record($class);

        return array_any($schema->getFlatComponents(withActions: false), static fn(mixed $component): bool => $component instanceof Entry);
    }

    private function getFormName(): string
    {
        return $this->key === '' ? 'form' : $this->key;
    }

    private function isFormName(string $name): bool
    {
        return in_array($name, ['form', $this->getFormName()], true);
    }
}

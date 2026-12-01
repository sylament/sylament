<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use BackedEnum;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Actions\BulkActionGroup;
use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Commands\Concerns\HasPanel;
use Sylament\Panels\Commands\FileGenerators\RecordSchemaGenerator;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\RecordManager;
use Sylament\Support\Commands\Concerns\CanManipulateFiles;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Question\Question;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

use function Sylament\Support\plural;
use function Symfony\Component\String\u;

/**
 * `make:sylament-resource`, the counterpart of Filament's `make:filament-resource`: a resource for a Doctrine entity,
 * with its list, create and edit pages.
 *
 * @internal
 */
class MakeResourceCommand extends AbstractMaker
{
    use CanManipulateFiles;
    use HasPanel;

    public function __construct(
        private readonly PanelRegistry $panelRegistry,
        private readonly ?ManagerRegistry $managerRegistry,
    ) {
    }

    public static function getCommandName(): string
    {
        return 'make:sylament-resource';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a Sylament panel resource for an entity, with its list, create and edit pages';
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command
            ->addArgument(name: 'model', mode: InputArgument::OPTIONAL, description: 'The entity, as its short name (<fg=yellow>Article</>) or its class (<fg=yellow>App\\Entity\\Article</>)')
            ->addOption(name: 'model-namespace', mode: InputOption::VALUE_REQUIRED, description: 'The namespace of the entity when the argument is a short name', default: 'App\\Entity')
            ->addOption(name: 'record-title-attribute', mode: InputOption::VALUE_REQUIRED, description: 'The field that titles a record')
            ->addOption(name: 'generate', shortcut: 'G', mode: InputOption::VALUE_NONE, description: "Generate the form and table from the entity's Doctrine mapping")
            ->addOption(name: 'resource-namespace', mode: InputOption::VALUE_REQUIRED, description: 'The namespace to create the resource in, among those the panel discovers')
            ->setHelp('Creates <info><Plural>/<Model>Resource.php</info> and its <info>Pages/</info> in the directory the panel discovers resources in, or in <info>src/Sylament/Resources</info> when it discovers none.');

        $this->configurePanelOption($command);
        $this->configureForceOption($command);
        $inputConfig->setArgumentAsNonInteractive('model');
    }

    public function configureDependencies(DependencyBuilder $dependencies): void
    {
    }

    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
    {
        if (! is_string($input->getArgument('model'))) {
            $input->setArgument('model', $io->askQuestion(new Question('Which entity is the resource for?')
                ->setAutocompleterValues($this->getEntityClasses())
                ->setValidator(static fn (mixed $value): string => (is_string($value) && (mb_trim($value) !== '')) ? mb_trim($value) : throw new RuntimeCommandException('Name the entity.'))));
        }

        $class = $this->resolveRecordClass($input);

        if (! is_string($input->getOption('record-title-attribute'))) {
            $title = $io->askQuestion(new Question('What is the title attribute for this entity? (leave blank for none)')
                ->setAutocompleterValues($this->getMetadata($class)->getFieldNames()));

            if (is_string($title) && (mb_trim($title) !== '')) {
                $input->setOption('record-title-attribute', mb_trim($title));
            }
        }

        $this->askForPanel($input, $io);
        $this->askForComponentNamespace($input, $io, 'resource-namespace', $this->getPanel($input)->getResourceNamespaces(), 'Which namespace would you like to create the resource in?');

        if (! $input->getOption('generate')) {
            $input->setOption('generate', $io->confirm("Should the form and table be generated from the entity's Doctrine mapping?", false));
        }
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $class = $this->resolveRecordClass($input);
        $metadata = $this->getMetadata($class);
        $model = u($class)->afterLast('\\')->toString();
        $plural = plural($model);
        $panel = $this->getPanel($input);
        $chosenNamespace = $input->getOption('resource-namespace');
        ['namespace' => $resourcesNamespace, 'directory' => $resourcesDirectory] = $this->getComponentLocation(
            $panel,
            $panel->getResourceNamespaces(),
            $panel->getResourceDirectories(),
            is_string($chosenNamespace) ? $chosenNamespace : null,
            'Resources',
            $generator->getRootNamespace(),
        );

        $namespace = "{$resourcesNamespace}\\{$plural}";
        $directory = "{$resourcesDirectory}/{$plural}";
        $resource = "{$model}Resource";
        $pages = ['list' => "List{$plural}", 'create' => "Create{$model}", 'edit' => "Edit{$model}"];

        $titleAttribute = $input->getOption('record-title-attribute');
        $titleAttribute = is_string($titleAttribute) ? $titleAttribute : null;

        if (($titleAttribute !== null) && (! $metadata->hasField($titleAttribute)) && (! $metadata->hasAssociation($titleAttribute))) {
            throw new RuntimeCommandException(sprintf('%s maps no "%s" field.', $class, $titleAttribute));
        }

        ['form' => $form, 'table' => $table, 'uses' => $uses, 'notes' => $notes] = match (true) {
            (bool) $input->getOption('generate') => new RecordSchemaGenerator($this->getManagerRegistry())->generate($metadata, $resource),
            $titleAttribute !== null => [
                'form' => ["            TextInput::make('{$titleAttribute}')\n                ->required()\n                ->maxLength(255),"],
                'table' => ["                TextColumn::make('{$titleAttribute}')\n                    ->searchable(),"],
                'uses' => [TextInput::class, TextColumn::class],
                'notes' => [],
            ],
            default => ['form' => [], 'table' => [], 'uses' => [], 'notes' => []],
        };

        $files = [
            "{$directory}/{$resource}.php" => $this->renderStub(__DIR__ . '/Resource.stub', [
                '{{ namespace }}' => $namespace,
                '{{ uses }}' => $this->renderUses([
                    $class,
                    BackedEnum::class,
                    BulkActionGroup::class,
                    DeleteBulkAction::class,
                    EditAction::class,
                    Resource::class,
                    Schema::class,
                    Table::class,
                    ...array_map(static fn (string $page): string => "{$namespace}\\Pages\\{$page}", array_values($pages)),
                    ...$uses,
                ]),
                '{{ class }}' => $resource,
                '{{ model }}' => $model,
                '{{ record_title_attribute }}' => ($titleAttribute === null) ? '' : "\n    protected static ?string \$recordTitleAttribute = '{$titleAttribute}';\n",
                '{{ form_components }}' => implode("\n", ($form === []) ? ['            //'] : $form),
                '{{ table_columns }}' => implode("\n", ($table === []) ? ['                //'] : $table),
                '{{ list_page }}' => $pages['list'],
                '{{ create_page }}' => $pages['create'],
                '{{ edit_page }}' => $pages['edit'],
            ]),
        ];

        foreach ([
            'list' => ['ResourceListRecordsPage', [ListRecords::class, CreateAction::class]],
            'create' => ['ResourceCreateRecordPage', [CreateRecord::class]],
            'edit' => ['ResourceEditRecordPage', [EditRecord::class, DeleteAction::class]],
        ] as $page => [$stub, $pageUses]) {
            $files["{$directory}/Pages/{$pages[$page]}.php"] = $this->renderStub(__DIR__ . "/{$stub}.stub", [
                '{{ namespace }}' => "{$namespace}\\Pages",
                '{{ uses }}' => $this->renderUses(["{$namespace}\\{$resource}", AsLiveComponent::class, ...$pageUses]),
                '{{ class }}' => $pages[$page],
                '{{ resource }}' => $resource,
            ]);
        }

        $this->writeFiles($generator, $files, (bool) $input->getOption('force'));

        foreach ($notes as $note) {
            $io->note($note);
        }

        $this->writeSuccessMessage($io);
        $io->text(sprintf('Sylament resource [%s\\%s] created successfully.', $namespace, $resource));

        if ($panel->getResourceNamespaces() === []) {
            $io->text('Make sure to register the resource with [resources()] or discover it with [discoverResources()] in the panel service provider.');
        }
    }

    protected function getPanelRegistry(): PanelRegistry
    {
        return $this->panelRegistry;
    }

    private function getManagerRegistry(): ManagerRegistry
    {
        return $this->managerRegistry ?? throw new RuntimeCommandException('make:sylament-resource reads the entity from Doctrine: install doctrine/doctrine-bundle and enable DoctrineBundle.');
    }

    /**
     * @return class-string
     */
    private function resolveRecordClass(InputInterface $input): string
    {
        $model = $input->getArgument('model');

        if ((! is_string($model)) || (mb_trim($model) === '')) {
            throw new RuntimeCommandException('Name the entity the resource is for.');
        }

        $model = str_replace('/', '\\', mb_trim($model, '\\/ '));
        $modelNamespace = $input->getOption('model-namespace');

        if ((! str_contains($model, '\\')) && is_string($modelNamespace)) {
            $model = mb_trim($modelNamespace, '\\') . '\\' . u($model)->camel()->title()->toString();
        }

        if (str_ends_with($model, 'Resource') && (! class_exists($model))) {
            $model = mb_substr($model, 0, -mb_strlen('Resource'));
        }

        if (! class_exists($model)) {
            throw new RuntimeCommandException(sprintf('No class %s exists: create the entity first, for instance with make:entity.', $model));
        }

        return $model;
    }

    /**
     * @param class-string $class
     *
     * @return ClassMetadata<object>
     */
    private function getMetadata(string $class): ClassMetadata
    {
        $manager = RecordManager::find($this->getManagerRegistry(), $class)
            ?? throw new RuntimeCommandException(sprintf('Doctrine maps no %s: a resource lists the records of an entity.', $class));

        return $manager->getClassMetadata($class);
    }

    /**
     * @return list<string>
     */
    private function getEntityClasses(): array
    {
        $classes = [];

        foreach ($this->getManagerRegistry()->getManagers() as $manager) {
            foreach ($manager->getMetadataFactory()->getAllMetadata() as $metadata) {
                if (($metadata instanceof ClassMetadata) && (! $metadata->isMappedSuperclass) && (! $metadata->isEmbeddedClass)) {
                    $classes[] = $metadata->getName();
                }
            }
        }

        sort($classes);

        return $classes;
    }
}

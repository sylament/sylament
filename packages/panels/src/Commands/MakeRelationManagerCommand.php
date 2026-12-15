<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Commands\Concerns\GeneratesRelationshipTable;
use Sylament\Panels\Commands\Concerns\HasPanel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Support\Commands\Concerns\CanManipulateFiles;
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

use function Symfony\Component\String\u;

/**
 * `make:sylament-relation-manager`, the counterpart of Filament's `make:filament-relation-manager`: a relation manager
 * for one of a resource's to-many associations.
 *
 * @internal
 */
class MakeRelationManagerCommand extends AbstractMaker
{
    use CanManipulateFiles;
    use GeneratesRelationshipTable;
    use HasPanel;

    public function __construct(
        private readonly PanelRegistry $panelRegistry,
        private readonly ?ManagerRegistry $managerRegistry,
    ) {}

    public static function getCommandName(): string
    {
        return 'make:sylament-relation-manager';
    }

    public static function getCommandDescription(): string
    {
        return "Create a relation manager for one of a resource's to-many associations";
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command
            ->addArgument(name: 'resource', mode: InputArgument::REQUIRED, description: 'The resource, as its class or short name (e.g. <fg=yellow>PostResource</>)')
            ->addArgument(name: 'relationship', mode: InputArgument::REQUIRED, description: "The to-many association on the resource's entity (e.g. <fg=yellow>comments</>)")
            ->addArgument(name: 'recordTitleAttribute', mode: InputArgument::OPTIONAL, description: 'The field that titles a related record (e.g. <fg=yellow>body</>)')
            ->addOption(name: 'attach', mode: InputOption::VALUE_NONE, description: 'Attach and detach records, for a many-to-many association')
            ->addOption(name: 'associate', mode: InputOption::VALUE_NONE, description: 'Associate and dissociate records, for a one-to-many association')
            ->addOption(name: 'generate', shortcut: 'G', mode: InputOption::VALUE_NONE, description: "Generate the form and table from the related entity's Doctrine mapping")
            ->addOption(name: 'record-title-attribute', mode: InputOption::VALUE_REQUIRED, description: 'The field that titles a related record, which wins over the argument')
            ->addOption(name: 'resource-namespace', mode: InputOption::VALUE_REQUIRED, description: 'The namespace to find the resource in, among those the panel discovers')
            ->setHelp("Creates <info>RelationManagers/<Relationship>RelationManager.php</info> beside the resource; add it to the resource's <info>getRelations()</info>. Without --attach or --associate, the association's Doctrine mapping picks one.");

        $this->configurePanelOption($command);
        $this->configureForceOption($command);
        $inputConfig->setArgumentAsNonInteractive('recordTitleAttribute');
    }

    public function configureDependencies(DependencyBuilder $dependencies): void {}

    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
    {
        $this->askForPanel($input, $io);
        $this->askForComponentNamespace($input, $io, 'resource-namespace', $this->getPanel($input)->getResourceNamespaces(), 'Which namespace would you like to search for resources in?');

        if ($this->getTitleAttribute($input) === null) {
            $input->setArgument('recordTitleAttribute', $io->askQuestion(new Question('What is the title attribute for the related records?')
                ->setValidator(static fn(mixed $value): string => (is_string($value) && (mb_trim($value) !== '')) ? mb_trim($value) : throw new RuntimeCommandException('Name the title attribute.'))));
        }
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $panel = $this->getPanel($input);
        $resourceName = $input->getArgument('resource');
        $relationship = $input->getArgument('relationship');
        $titleAttribute = $this->getTitleAttribute($input);

        if ((! is_string($resourceName)) || (! is_string($relationship)) || ($titleAttribute === null)) {
            throw new RuntimeCommandException('Name the resource, the relationship and the title attribute.');
        }

        $chosenNamespace = $input->getOption('resource-namespace');
        $resource = $this->findResource($panel, $resourceName, $generator->getRootNamespace(), is_string($chosenNamespace) ? $chosenNamespace : null);
        $recordClass = $this->getRecordClass($resource);
        $mapping = $this->getToManyMapping($recordClass, $relationship);
        $isAttach = $this->isAttach((bool) $input->getOption('attach'), (bool) $input->getOption('associate'), $io, $mapping, $relationship);
        ['namespace' => $namespace, 'directory' => $directory] = $this->getResourceSubLocation($resource, 'RelationManagers');
        $class = u($relationship)->camel()->title()->append('RelationManager')->toString();
        ['replacements' => $replacements, 'uses' => $uses, 'notes' => $notes] = $this->getRelationshipReplacements($recordClass, $mapping, $relationship, $titleAttribute, $isAttach, (bool) $input->getOption('generate'));

        $this->writeFiles($generator, [
            "{$directory}/{$class}.php" => $this->renderStub(dirname(__DIR__, 2) . '/stubs/RelationManager.stub', [
                ...$replacements,
                '{{ namespace }}' => $namespace,
                '{{ uses }}' => $this->renderUses([AsLiveComponent::class, RelationManager::class, ...$uses]),
                '{{ class }}' => $class,
            ]),
        ], (bool) $input->getOption('force'));

        foreach ($notes as $note) {
            $io->note($note);
        }

        $this->writeSuccessMessage($io);
        $io->text(sprintf('Sylament relation manager [%s\\%s] created successfully.', $namespace, $class));
        $io->text(sprintf('Make sure to register the relation in [%s::getRelations()].', $resource));
    }

    protected function getPanelRegistry(): PanelRegistry
    {
        return $this->panelRegistry;
    }

    protected function getManagerRegistry(): ManagerRegistry
    {
        return $this->managerRegistry ?? throw new RuntimeCommandException('make:sylament-relation-manager reads the relationship from Doctrine: install doctrine/doctrine-bundle and enable DoctrineBundle.');
    }

    private function getTitleAttribute(InputInterface $input): ?string
    {
        $option = $input->getOption('record-title-attribute');
        $title = (is_string($option) && (mb_trim($option) !== '')) ? $option : $input->getArgument('recordTitleAttribute');

        return (is_string($title) && (mb_trim($title) !== '')) ? mb_trim($title) : null;
    }
}

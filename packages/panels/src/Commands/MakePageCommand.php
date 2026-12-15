<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Actions\DeleteAction;
use Sylament\Panels\Commands\Concerns\GeneratesRelationshipTable;
use Sylament\Panels\Commands\Concerns\HasPanel;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Pages\Concerns\InteractsWithRecord;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Panels\Resources\Pages\Page as ResourcePage;
use Sylament\Panels\Resources\Resource;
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
 * `make:sylament-page`, the counterpart of Filament's `make:filament-page`: a custom page and its Twig template, or a
 * page of a resource, of Filament's `--type` values.
 *
 * @internal
 */
class MakePageCommand extends AbstractMaker
{
    use CanManipulateFiles;
    use GeneratesRelationshipTable;
    use HasPanel;

    private const string CUSTOM = 'custom';

    private const string CREATE = 'create';

    private const string EDIT = 'edit';

    private const string MANAGE_RELATED = 'managerelated';

    /**
     * What the prompts of a related-records page answered, which Filament asks for and gives no option to: the
     * relationship, then the field that titles a related record.
     */
    private ?string $relationship = null;

    /**
     * The namespace the prompt chose for a custom page among those the panel discovers, which Filament asks in a prompt
     * and gives no option to.
     */
    private ?string $pageNamespace = null;

    private ?string $recordTitleAttribute = null;

    public function __construct(
        private readonly PanelRegistry $panelRegistry,
        private readonly ?ManagerRegistry $managerRegistry,
        private readonly string $templatesDirectory,
    ) {}

    public static function getCommandName(): string
    {
        return 'make:sylament-page';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a Sylament panel page, or a page of a resource, with its Twig template';
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command
            ->addArgument(name: 'name', mode: InputArgument::REQUIRED, description: 'The class name of the page (e.g. <fg=yellow>Settings</>)')
            ->addOption(name: 'resource', shortcut: 'R', mode: InputOption::VALUE_REQUIRED, description: "The resource to create the page in, as its class or short name; the page then goes in the resource's Pages")
            ->addOption(name: 'resource-namespace', mode: InputOption::VALUE_REQUIRED, description: 'The namespace to find the resource in')
            ->addOption(name: 'type', shortcut: 'T', mode: InputOption::VALUE_REQUIRED, description: 'The type of resource page to create: custom, create, edit or managerelated')
            ->setHelp('Creates a custom page class with a template that extends the panel page partial and fills its <info>page_content</info> block, in the namespace the panel discovers pages in (asked when it discovers several), or <info>src/Sylament/Pages</info> when it discovers none. With --resource it creates a page of that resource, of --type.');

        $this->configurePanelOption($command);
        $this->configureForceOption($command);
    }

    public function configureDependencies(DependencyBuilder $dependencies): void {}

    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
    {
        $this->relationship = null;
        $this->recordTitleAttribute = null;
        $this->pageNamespace = null;
        $this->askForPanel($input, $io);

        if ((! is_string($input->getOption('resource'))) && $io->confirm('Would you like to create this page in a resource?', false)) {
            $input->setOption('resource', $io->askQuestion(new Question('Which resource would you like to create this page in?')
                ->setAutocompleterValues($this->getPanel($input)->getResources())
                ->setValidator(static fn(mixed $value): string => (is_string($value) && (mb_trim($value) !== '')) ? mb_trim($value) : throw new RuntimeCommandException('Name the resource.'))));
        }

        if (is_string($input->getOption('resource'))) {
            if (! is_string($input->getOption('type'))) {
                $input->setOption('type', $io->choice('Which type of resource page would you like to create?', [self::CUSTOM => 'Custom', self::CREATE => 'Create', self::EDIT => 'Edit', self::MANAGE_RELATED => 'Manage relationship'], self::CUSTOM));
            }

            if ($this->getType($input) === self::MANAGE_RELATED) {
                $this->relationship = $this->ask($io, 'What is the relationship?');
                $this->recordTitleAttribute = $this->ask($io, 'What is the title attribute for the related records?');
            }

            return;
        }

        $namespaces = array_values(array_unique(array_map(static fn(string $namespace): string => mb_trim($namespace, '\\'), $this->getPanel($input)->getPageNamespaces())));

        if (count($namespaces) > 1) {
            $chosen = $io->choice('Which namespace would you like to create the page in?', $namespaces, $namespaces[0]);
            $this->pageNamespace = is_string($chosen) ? $chosen : null;
        }
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $name = $input->getArgument('name');

        if ((! is_string($name)) || (preg_match('/^[A-Za-z_]\w*\z/', $name) !== 1)) {
            throw new RuntimeCommandException('The page name must be a class name, such as "Settings".');
        }

        $name = ucfirst($name);
        [$pageNamespace, $relationship, $recordTitleAttribute] = [$this->pageNamespace, $this->relationship, $this->recordTitleAttribute];
        $this->pageNamespace = null;
        $this->relationship = null;
        $this->recordTitleAttribute = null;
        $panel = $this->getPanel($input);
        $resourceName = $input->getOption('resource');
        $isForced = (bool) $input->getOption('force');
        $type = $this->getType($input);

        if (is_string($resourceName)) {
            $chosenResourceNamespace = $input->getOption('resource-namespace');
            $resource = $this->findResource($panel, $resourceName, $generator->getRootNamespace(), is_string($chosenResourceNamespace) ? $chosenResourceNamespace : null);
            ['namespace' => $namespace, 'directory' => $directory] = $this->getResourceSubLocation($resource, 'Pages');
            $class = "{$namespace}\\{$name}";
            $this->generateResourcePage($io, $generator, $type, $resource, $namespace, $directory, $name, $isForced, $relationship, $recordTitleAttribute);
            $io->text(sprintf('Sylament page [%s] created successfully.', $class));
            $io->text(sprintf('Make sure to register the page in [%s::getPages()].', $resource));

            return;
        }

        if ($type !== self::CUSTOM) {
            throw new RuntimeCommandException(sprintf('A %s page belongs to a resource: pass --resource.', $type));
        }

        if (is_string($input->getOption('resource-namespace'))) {
            throw new RuntimeCommandException('--resource-namespace narrows the search for a resource: pass --resource.');
        }

        ['namespace' => $namespace, 'directory' => $directory] = $this->getComponentLocation(
            $panel,
            $panel->getPageNamespaces(),
            $panel->getPageDirectories(),
            $pageNamespace,
            'Pages',
            $generator->getRootNamespace(),
        );
        $template = $this->getTemplateName("{$namespace}\\{$name}", $generator->getRootNamespace());

        $this->writeFiles($generator, [
            "{$directory}/{$name}.php" => $this->renderStub(dirname(__DIR__, 2) . '/stubs/Page.stub', [
                '{{ namespace }}' => $namespace,
                '{{ uses }}' => $this->renderUses([Page::class, AsLiveComponent::class]),
                '{{ class }}' => $name,
                '{{ template }}' => $template,
            ]),
            mb_rtrim($this->templatesDirectory, '/') . "/{$template}" => $this->renderStub(dirname(__DIR__, 2) . '/stubs/PageTemplate.stub', []),
        ], $isForced);

        $this->writeSuccessMessage($io);
        $io->text(sprintf('Sylament page [%s\\%s] created successfully.', $namespace, $name));

        if ($panel->getPageNamespaces() === []) {
            $io->text('Make sure to register the page with [pages()] or discover it with [discoverPages()] in the panel service provider.');
        }
    }

    private function ask(ConsoleStyle $io, string $question): string
    {
        $answer = $io->askQuestion(new Question($question)
            ->setValidator(static fn(mixed $value): string => (is_string($value) && (mb_trim($value) !== '')) ? mb_trim($value) : throw new RuntimeCommandException('Answer the question.')));

        return is_string($answer) ? $answer : throw new RuntimeCommandException('Answer the question.');
    }

    protected function getPanelRegistry(): PanelRegistry
    {
        return $this->panelRegistry;
    }

    protected function getManagerRegistry(): ManagerRegistry
    {
        return $this->managerRegistry ?? throw new RuntimeCommandException('A related-records page reads the relationship from Doctrine: install doctrine/doctrine-bundle and enable DoctrineBundle.');
    }

    /**
     * @param class-string<Resource> $resource
     */
    private function generateResourcePage(ConsoleStyle $io, Generator $generator, string $type, string $resource, string $namespace, string $directory, string $name, bool $isForced, ?string $relationship, ?string $titleAttribute): void
    {
        $resourceShortName = u($resource)->afterLast('\\')->toString();
        $replacements = ['{{ namespace }}' => $namespace, '{{ class }}' => $name, '{{ resource }}' => $resourceShortName];

        if ($type === self::CUSTOM) {
            $template = $this->getTemplateName("{$namespace}\\{$name}", $generator->getRootNamespace());

            $this->writeFiles($generator, [
                "{$directory}/{$name}.php" => $this->renderStub(dirname(__DIR__, 2) . '/stubs/ResourcePage.stub', [
                    ...$replacements,
                    '{{ uses }}' => $this->renderUses([$resource, ResourcePage::class, InteractsWithRecord::class, AsLiveComponent::class]),
                    '{{ template }}' => $template,
                ]),
                mb_rtrim($this->templatesDirectory, '/') . "/{$template}" => $this->renderStub(dirname(__DIR__, 2) . '/stubs/PageTemplate.stub', []),
            ], $isForced);
        } elseif ($type === self::MANAGE_RELATED) {
            if (($relationship === null) || ($titleAttribute === null)) {
                throw new RuntimeCommandException('A related-records page needs its relationship and the title attribute of its records: run the command interactively to give them.');
            }

            $recordClass = $this->getRecordClass($resource);
            $mapping = $this->getToManyMapping($recordClass, $relationship);
            ['replacements' => $related, 'uses' => $uses, 'notes' => $notes] = $this->getRelationshipReplacements($recordClass, $mapping, $relationship, $titleAttribute, $this->isAttach(false, false, $io, $mapping, $relationship), false);

            $this->writeFiles($generator, [
                "{$directory}/{$name}.php" => $this->renderStub(dirname(__DIR__, 2) . '/stubs/ResourceManageRelatedRecordsPage.stub', [
                    ...$replacements,
                    ...$related,
                    '{{ uses }}' => $this->renderUses([$resource, ManageRelatedRecords::class, AsLiveComponent::class, ...$uses]),
                ]),
            ], $isForced);

            foreach ($notes as $note) {
                $io->note($note);
            }
        } else {
            [$stub, $uses] = ($type === self::CREATE)
                ? ['ResourceCreateRecordPage', [CreateRecord::class]]
                : ['ResourceEditRecordPage', [EditRecord::class, DeleteAction::class]];

            $this->writeFiles($generator, [
                "{$directory}/{$name}.php" => $this->renderStub(dirname(__DIR__, 2) . "/stubs/{$stub}.stub", [
                    ...$replacements,
                    '{{ uses }}' => $this->renderUses([$resource, AsLiveComponent::class, ...$uses]),
                ]),
            ], $isForced);
        }

        $this->writeSuccessMessage($io);
    }

    /**
     * @return self::CUSTOM|self::CREATE|self::EDIT|self::MANAGE_RELATED
     */
    private function getType(InputInterface $input): string
    {
        $type = $input->getOption('type');

        if (! is_string($type)) {
            return self::CUSTOM;
        }

        $normalized = u($type)->lower()->replace('-', '')->replace('_', '')->toString();

        return match ($normalized) {
            'custom' => self::CUSTOM,
            'create', 'createrecord' => self::CREATE,
            'edit', 'editrecord' => self::EDIT,
            'managerelated', 'related', 'relation', 'relationship', 'managerelatedrecords' => self::MANAGE_RELATED,
            'view', 'viewrecord' => throw new RuntimeCommandException('A view page is not supported yet: Sylament has no ViewRecord page.'),
            default => throw new RuntimeCommandException(sprintf('Unknown page type "%s": the types are custom, create, edit and managerelated.', $type)),
        };
    }
}

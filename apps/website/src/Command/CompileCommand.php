<?php

declare(strict_types=1);

namespace Sylament\Website\Command;

use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Schemas\State\AssociationReader;
use Sylament\Website\CompileError;
use Sylament\Website\Example\Example;
use Sylament\Website\Example\ExampleClassLoader;
use Sylament\Website\Example\ExampleKind;
use Sylament\Website\Example\ExampleLoader;
use Sylament\Website\Example\ExampleRenderer;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Host\FixtureRelationship;
use Sylament\Website\Output\AssetWriter;
use Sylament\Website\Output\ClassMapWriter;
use Sylament\Website\Output\LlmsWriter;
use Sylament\Website\Output\PageWriter;
use Sylament\Website\Output\SidebarWriter;
use Sylament\Website\Page\NavigationReader;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\PageParser;
use Sylament\Website\Page\Tag;
use Sylament\Website\Page\UtilityInjectionReader;
use Sylament\Website\Page\UtilitySet;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Compiles the docs source into what the site copies, all or nothing: a failed compile leaves the
 * previous build in place.
 */
#[AsCommand(name: 'docs:compile', description: 'Compile the docs pages into the Starlight pages, preview assets and AI exports the site copies')]
final class CompileCommand extends Command
{
    private readonly string $repositoryRoot;

    public function __construct(
        #[Autowire(param: 'sylament_docs.source_root')]
        private readonly string $sourceRoot,
        #[Autowire(param: 'sylament_docs.build_dir')]
        private readonly string $buildDir,
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
        private readonly PageParser $pageParser,
        private readonly ExampleLoader $exampleLoader,
        private readonly ExampleRenderer $exampleRenderer,
        private readonly PageWriter $pageWriter,
        private readonly AssetWriter $assetWriter,
        private readonly LlmsWriter $llmsWriter,
        private readonly NavigationReader $navigationReader,
        private readonly UtilityInjectionReader $utilityInjectionReader,
        private readonly SidebarWriter $sidebarWriter,
        private readonly ClassMapWriter $classMapWriter,
        private readonly AssociationReader $associationReader,
        private readonly ResourceRegistry $resources,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
        $this->repositoryRoot = dirname($projectDir, 2);

        parent::__construct();
    }

    public function __invoke(
        OutputInterface $output,
        #[Option('Compile into a temporary directory and keep nothing, to check every page')]
        bool $check = false,
        #[Option('The directory to write the build into, var/docs/build by default')]
        ?string $out = null,
    ): int {
        $explicit = $out !== null;
        $out ??= $this->buildDir;
        $temporary = dirname($out) . '/.' . basename($out) . '-' . bin2hex(random_bytes(4));

        try {
            $pages = $this->compileInto($temporary);

            if (! $check) {
                if ($explicit && is_dir($out) && ! is_file($out . '/head.json') && new Finder()->in($out)->ignoreDotFiles(false)->ignoreVCS(false)->depth(0)->hasResults()) {
                    ($output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output)->writeln(sprintf('%s is not empty and holds no earlier build (no head.json): refusing to delete it.', $out), OutputInterface::OUTPUT_RAW);

                    return self::FAILURE;
                }

                $this->filesystem->remove($out);
                $this->filesystem->rename($temporary, $out);
            }
        } catch (CompileError $compileError) {
            ($output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output)->writeln($compileError->getMessage(), OutputInterface::OUTPUT_RAW);

            return self::FAILURE;
        } finally {
            $this->filesystem->remove($temporary);
        }

        $output->writeln($check ? sprintf('Checked %d pages.', $pages) : sprintf('Compiled %d pages into %s.', $pages, $out));

        return self::SUCCESS;
    }

    /**
     * @return int the number of pages compiled
     */
    private function compileInto(string $directory): int
    {
        $pages = [];

        foreach (new Finder()->files()->in($this->sourceRoot)->name('*.md')->sortByName() as $file) {
            $pages[] = $this->pageParser->parse($this->sourceRoot, $file->getRelativePathname());
        }

        $this->checkEveryExampleTagged($pages);
        $this->checkFixturesLoadInProduction();
        $navigation = $this->navigationReader->read($this->sourceRoot, $pages);

        $this->filesystem->mkdir(["{$directory}/content/docs", "{$directory}/public"]);
        $this->assetWriter->writeAssets($directory);
        $notificationsHost = $this->exampleRenderer->renderNotificationsHost();

        foreach ($pages as $page) {
            $examplesByLine = [];

            foreach ($page->tags as $index => $tag) {
                $example = $this->render($page, $tag, $index + 1);
                $examplesByLine[$tag->line] = $example;

                if ($example instanceof RenderedExample && $example->framed) {
                    $this->assetWriter->writeFrame($page, $index + 1, $example, $directory);
                }
            }

            $this->pageWriter->write($page, $examplesByLine, $directory, $notificationsHost);
            $this->llmsWriter->writePage($page, $examplesByLine, $directory);
        }

        $this->llmsWriter->writeIndex($navigation, $directory);
        $this->sidebarWriter->write($navigation, $directory);
        $this->classMapWriter->write($directory);

        return count($pages);
    }

    /**
     * Anything an example throws fails the compile at its tag, naming the example.
     */
    private function render(Page $page, Tag $tag, int $number): RenderedExample|UtilitySet
    {
        if ($tag->name === 'UtilityInjection') {
            return $this->utilityInjectionReader->resolve($this->sourceRoot, $tag, $page->path . '.md');
        }

        $name = $tag->attributes['name'] ?? null;

        if ($tag->name !== 'Example' || ! is_string($name)) {
            throw new LogicException(sprintf('%s.md:%d: the compile renders only an <Example> with a name and a <UtilityInjection>.', $page->path, $tag->line));
        }

        try {
            if (isset($tag->attributes['no-preview'])) {
                return $this->exampleRenderer->renderCode($name, $this->exampleLoader->locate($this->sourceRoot, $name, $page->path . '.md', $tag->line));
            }

            $example = $this->exampleLoader->load($this->sourceRoot, $name, $page->path . '.md', $tag->line);
            $record = $tag->attributes['record'] ?? null;
            $relationship = $tag->attributes['relationship'] ?? null;
            $framedPage = $tag->attributes['page'] ?? null;
            $submit = isset($tag->attributes['submit']);

            if (is_string($record)) {
                $this->checkRecord($page, $tag, $example, $record);
            }

            if (is_string($relationship)) {
                $this->checkRelationship($page, $tag, $example, $relationship);
            }

            if (is_string($framedPage)) {
                $this->checkPage($page, $tag, $example, $framedPage);
            }

            if ($submit && $example->kind === ExampleKind::Resource) {
                throw new CompileError($page->path . '.md', $tag->line, sprintf('the resource example "%s" cannot take submit: its page saves the record', $name));
            }

            if ($submit && $example->kind !== ExampleKind::Schema) {
                throw new CompileError($page->path . '.md', $tag->line, sprintf('the %s example "%s" cannot take submit: only a schema example shows one', $example->kind->value, $name));
            }

            return $this->exampleRenderer->render($example, 'docs_' . str_replace('/', '_', $page->path) . '_' . $number, submit: $submit, record: is_string($record) ? $record : null, relationship: is_string($relationship) ? $relationship : null, page: is_string($framedPage) ? $framedPage : null);
        } catch (Throwable $throwable) {
            if ($throwable instanceof CompileError) {
                throw $throwable;
            }

            throw new CompileError($page->path . '.md', $tag->line, $name . ': ' . str_replace([$this->sourceRoot . '/', $this->repositoryRoot . '/'], '', $throwable->getMessage()), $throwable);
        }
    }

    /**
     * The class map registers a class no tag names as a previewed example's, so the served kernel
     * would load its parent; a file under `fixtures/` is no example.
     *
     * @param list<Page> $pages every page the source holds
     */
    private function checkEveryExampleTagged(array $pages): void
    {
        $named = [];

        foreach ($pages as $page) {
            foreach ($page->tags as $tag) {
                $name = $tag->attributes['name'] ?? null;

                if ($tag->name === 'Example' && is_string($name)) {
                    $named[$name] = true;
                }
            }
        }

        foreach (new Finder()->files()->in($this->sourceRoot)->exclude('/fixtures')->name(['*.php', '*.html.twig'])->sortByName() as $file) {
            $path = $file->getRelativePathname();
            $name = mb_substr($path, 0, -mb_strlen(str_ends_with($path, '.php') ? '.php' : '.html.twig'));

            if (! isset($named[$name])) {
                throw new CompileError($path, 1, sprintf('no <Example> tag names this file: name it in a tag as "%s", or put a class examples only use under fixtures/', $name));
            }
        }
    }

    /**
     * The served kernel registers the concrete classes under `fixtures/` and walks their parents at
     * warmup, so one that extends PHPUnit's `TestCase` would fatal in the `--no-dev` image.
     */
    private function checkFixturesLoadInProduction(): void
    {
        foreach (ExampleClassLoader::fixtureClassesExtending(TestCase::class) as $class => $file) {
            throw new CompileError($file, 1, sprintf('the class %s extends a PHPUnit TestCase, which the production image does not install: show a test as a no-preview example in a testing page, never under fixtures/', $class));
        }
    }

    private function checkRecord(Page $page, Tag $tag, Example $example, string $record): void
    {
        if (! in_array($example->kind, [ExampleKind::Schema, ExampleKind::Table], true)) {
            throw new CompileError($page->path . '.md', $tag->line, sprintf('the %s example "%s" cannot take record: only a schema or table example binds one', $example->kind->value, $example->name));
        }

        if (ExampleClassLoader::fixtureEntityClass($record) === null) {
            throw new CompileError($page->path . '.md', $tag->line, sprintf('the record "%s" is no entity of fixtures/Entity/', $record));
        }
    }

    private function checkPage(Page $page, Tag $tag, Example $example, string $framedPage): void
    {
        $resourceClass = $example->value;

        if ($example->kind !== ExampleKind::Resource || ! is_string($resourceClass) || ! is_subclass_of($resourceClass, Resource::class)) {
            throw new CompileError($page->path . '.md', $tag->line, sprintf('the %s example "%s" cannot take page: only a resource example frames one of its pages', $example->kind->value, $example->name));
        }

        $pages = array_keys($this->resources->get($resourceClass)->getPages());

        if (! in_array($framedPage, $pages, true)) {
            throw new CompileError($page->path . '.md', $tag->line, sprintf(
                'the resource %s has no page "%s"%s',
                $resourceClass,
                $framedPage,
                $pages === [] ? '' : ': its pages are ' . implode(', ', $pages),
            ));
        }
    }

    private function checkRelationship(Page $page, Tag $tag, Example $example, string $relationship): void
    {
        if ($example->kind !== ExampleKind::Table) {
            throw new CompileError($page->path . '.md', $tag->line, sprintf('the %s example "%s" cannot take relationship: only a table example lists one', $example->kind->value, $example->name));
        }

        try {
            FixtureRelationship::parse($relationship, $this->associationReader);
        } catch (InvalidArgumentException $invalidArgumentException) {
            throw new CompileError($page->path . '.md', $tag->line, $invalidArgumentException->getMessage(), $invalidArgumentException);
        }
    }
}

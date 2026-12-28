<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands\Concerns;

use ReflectionClass;
use Sylament\Panels\Exceptions\NoDefaultPanelSetException;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Resource;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

use function Sylament\Support\plural;
use function Symfony\Component\String\u;

/**
 * The panel a maker generates for, and where it puts what it generates in that panel: the chosen panel's discovered
 * namespaces, else the convention `sylament:install --panels` writes.
 *
 * @internal
 */
trait HasPanel
{
    abstract protected function getPanelRegistry(): PanelRegistry;

    abstract protected function getNamespaceDirectory(string $namespace): string;

    abstract protected function normalizePath(string $path): string;

    protected function configurePanelOption(Command $command): void
    {
        $command->addOption(name: 'panel', mode: InputOption::VALUE_REQUIRED, description: 'The ID of the panel to create it in');
    }

    protected function askForPanel(InputInterface $input, ConsoleStyle $io): void
    {
        if (is_string($input->getOption('panel'))) {
            return;
        }

        $panels = $this->getPanelRegistry()->all();

        if (count($panels) < 2) {
            return;
        }

        $input->setOption('panel', $io->choice('Which panel would you like to create this in?', array_keys($panels), $this->getDefaultPanelId()));
    }

    /**
     * The panel `--panel` names, else the only one, else the default one.
     *
     * @throws RuntimeCommandException when no panel exists, `--panel` names none, or several exist and none is the default
     */
    protected function getPanel(InputInterface $input): Panel
    {
        $panels = $this->getPanelRegistry()->all();

        if ($panels === []) {
            throw new RuntimeCommandException('Sylament has not been installed yet: run `php bin/console sylament:install --panels`.');
        }

        $id = $input->getOption('panel');

        if (is_string($id)) {
            return $panels[$id] ?? throw new RuntimeCommandException(sprintf('No panel has the ID "%s"; the panels are: %s.', $id, implode(', ', array_keys($panels))));
        }

        if (count($panels) === 1) {
            return array_first($panels);
        }

        try {
            return $this->getPanelRegistry()->getDefault();
        } catch (NoDefaultPanelSetException $e) {
            throw new RuntimeCommandException(sprintf('Several panels exist and none is the default, so pass --panel with one of: %s.', implode(', ', array_keys($panels))), previous: $e);
        }
    }

    /**
     * Where a panel's components of one kind go: the namespace and directory `--resource-namespace` (or the like)
     * picks among those the panel discovers, else its only or first one, else the convention
     * `sylament:install --panels` writes for the panel (`src/Sylament/Resources`, and `src/Sylament/<Studly id>/Resources`
     * beside the default panel).
     *
     * @param array<string> $namespaces the panel's discovered namespaces
     * @param array<string> $directories the panel's discovered directories, each paired with a namespace by index
     * @param 'Resources'|'Pages' $kind
     *
     * @return array{namespace: string, directory: string}
     *
     * @throws RuntimeCommandException when the chosen namespace is none the panel discovers
     */
    protected function getComponentLocation(Panel $panel, array $namespaces, array $directories, ?string $chosenNamespace, string $kind, string $rootNamespace): array
    {
        $locations = [];
        $directories = array_values($directories);

        foreach (array_values($namespaces) as $index => $namespace) {
            if (isset($directories[$index]) && (! str_contains($directories[$index], '/vendor/'))) {
                $locations[mb_trim($namespace, '\\')] = $this->normalizePath($directories[$index]);
            }
        }

        if ($chosenNamespace !== null) {
            $chosenNamespace = mb_trim($chosenNamespace, '\\');

            foreach ($locations as $namespace => $directory) {
                if (strcasecmp($namespace, $chosenNamespace) === 0) {
                    return ['namespace' => $namespace, 'directory' => $directory];
                }
            }

            if ($locations !== []) {
                throw new RuntimeCommandException(sprintf('The "%s" panel does not discover %s in %s; it discovers them in: %s.', $panel->getId(), mb_strtolower($kind), $chosenNamespace, implode(', ', array_keys($locations))));
            }

            return ['namespace' => $chosenNamespace, 'directory' => $this->getNamespaceDirectory($chosenNamespace)];
        }

        if ($locations !== []) {
            $namespace = array_key_first($locations);

            return ['namespace' => $namespace, 'directory' => $locations[$namespace]];
        }

        $segment = $this->isDefaultPanel($panel) ? '' : u($panel->getId())->camel()->title()->toString() . '\\';
        $namespace = mb_rtrim($rootNamespace, '\\') . "\\Sylament\\{$segment}{$kind}";

        return ['namespace' => $namespace, 'directory' => $this->getNamespaceDirectory($namespace)];
    }

    /**
     * @param array<string> $namespaces
     */
    protected function askForComponentNamespace(InputInterface $input, ConsoleStyle $io, string $option, array $namespaces, string $question): void
    {
        if (is_string($input->getOption($option))) {
            return;
        }

        $namespaces = array_values(array_unique(array_map(static fn(string $namespace): string => mb_trim($namespace, '\\'), $namespaces)));

        if (count($namespaces) < 2) {
            return;
        }

        $input->setOption($option, $io->choice($question, $namespaces, $namespaces[0]));
    }

    /**
     * The resource a name stands for: a class, or a short name with or without its `Resource` suffix, looked up in the
     * panel's resources and then in the namespaces it discovers (or the default one) as `<namespace>\<Name>Resource`
     * and `<namespace>\<Plural>\<Name>Resource`. The classes are autoloaded, not read from the container, since a
     * resource generated a moment ago is in no compiled list. A namespace narrows the search to it.
     *
     * @return class-string<Resource>
     *
     * @throws RuntimeCommandException when no resource of the name exists
     */
    protected function findResource(Panel $panel, string $name, string $rootNamespace, ?string $namespace = null): string
    {
        $name = mb_trim(str_replace('/', '\\', $name), '\\');
        $candidates = [];

        if (str_contains($name, '\\')) {
            $candidates[] = $name;
        } else {
            $base = str_ends_with($name, 'Resource') ? mb_substr($name, 0, -mb_strlen('Resource')) : $name;
            $namespaces = ($namespace !== null)
                ? [mb_trim($namespace, '\\')]
                : [...array_map(static fn(string $namespace): string => mb_trim($namespace, '\\'), $panel->getResourceNamespaces()), $this->getComponentLocation($panel, [], [], null, 'Resources', $rootNamespace)['namespace']];
            $plural = plural($base);

            foreach (array_unique($namespaces) as $candidateNamespace) {
                $candidates[] = "{$candidateNamespace}\\{$base}Resource";
                $candidates[] = "{$candidateNamespace}\\{$plural}\\{$base}Resource";
            }

            if ($namespace === null) {
                foreach ($panel->getResources() as $class) {
                    if (strcasecmp(u($class)->afterLast('\\')->toString(), "{$base}Resource") === 0) {
                        array_unshift($candidates, $class);
                    }
                }
            }
        }

        foreach ($candidates as $candidate) {
            if (class_exists($candidate) && is_subclass_of($candidate, Resource::class)) {
                return $candidate;
            }
        }

        throw new RuntimeCommandException(sprintf('No resource "%s" was found for the "%s" panel; tried %s.', $name, $panel->getId(), implode(', ', array_unique($candidates))));
    }

    /**
     * The record class a resource declares, read from its static property: the resource may be a class no container
     * has built yet.
     *
     * @param class-string<Resource> $resource
     *
     * @return class-string
     */
    protected function getRecordClass(string $resource): string
    {
        $recordClass = new ReflectionClass($resource)->getStaticPropertyValue('recordClass', null);

        if ((! is_string($recordClass)) || (! class_exists($recordClass))) {
            throw new RuntimeCommandException(sprintf('The resource %s declares no record class: set its $recordClass static property.', $resource));
        }

        return $recordClass;
    }

    /**
     * Where a resource's own classes go: Filament's two layouts, the directory of a resource in its plural's namespace
     * (`Posts\PostResource`), else a directory named after the resource file.
     *
     * @param class-string<Resource> $resource
     * @param 'Pages'|'RelationManagers' $directory
     *
     * @return array{namespace: string, directory: string}
     */
    protected function getResourceSubLocation(string $resource, string $directory): array
    {
        $reflection = new ReflectionClass($resource);
        $file = $reflection->getFileName();

        if ($file === false) {
            throw new RuntimeCommandException(sprintf('%s is declared in no file, so the command cannot tell where its %s go.', $resource, $directory));
        }

        $namespaceBasename = u($reflection->getNamespaceName())->afterLast('\\')->toString();
        $base = u($reflection->getShortName())->beforeLast('Resource')->toString();

        if ($namespaceBasename === plural($base)) {
            return ['namespace' => "{$reflection->getNamespaceName()}\\{$directory}", 'directory' => dirname($file) . "/{$directory}"];
        }

        return ['namespace' => "{$resource}\\{$directory}", 'directory' => mb_substr($file, 0, -mb_strlen('.php')) . "/{$directory}"];
    }

    private function getDefaultPanelId(): ?string
    {
        return array_find($this->getPanelRegistry()->all(), static fn(Panel $panel): bool => $panel->isDefault())?->getId();
    }

    private function isDefaultPanel(Panel $panel): bool
    {
        return array_filter($this->getPanelRegistry()->all(), static fn(Panel $other): bool => ($other->getId() !== $panel->getId()) && $other->isDefault()) === [];
    }
}

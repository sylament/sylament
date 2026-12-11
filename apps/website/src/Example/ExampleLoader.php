<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

use Closure;
use LogicException;
use ReflectionClass;
use ReflectionFunction;
use ReflectionNamedType;
use Sylament\Actions\Action;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\Pages\Page as ResourcePage;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Components\Component;
use Sylament\Tables\Table;
use Sylament\Website\CompileError;

final class ExampleLoader
{
    /**
     * @param string $pagePath the page naming the example, for the error
     * @param int    $line     the line of its `<Example>` tag
     */
    public function load(string $sourceRoot, string $name, string $pagePath, int $line): Example
    {
        $file = $this->locate($sourceRoot, $name, $pagePath, $line);

        if (str_ends_with($file, '.html.twig')) {
            $source = file_get_contents($file);

            if ($source === false) {
                throw new LogicException(sprintf('Could not read %s.', $file));
            }

            return new Example($name, $file, ExampleKind::Twig, $source);
        }

        $value = ExampleClassLoader::requireOnce($file, $sourceRoot);

        if (is_string($value) && is_subclass_of($value, ResourcePage::class)) {
            throw new CompileError($pagePath, $line, sprintf(
                'the example "%s" returns the resource page %s, which its resource routes: return the resource and name the page with page="<key>"',
                $name,
                $value,
            ));
        }

        $kind = $this->kindOf($value, $file) ?? throw new CompileError($pagePath, $line, sprintf(
            'the example "%s" returns %s, which is no example: return a schema component or a list of them, a closure taking a Table, an Action, or the class name of a Page or a Resource the file declares',
            $name,
            get_debug_type($value),
        ));

        return new Example($name, $file, $kind, $value);
    }

    /**
     * The example's file, `<name>.php` or `<name>.html.twig`, found without running it.
     *
     * @param string $pagePath the page naming the example, for the error
     * @param int    $line     the line of its `<Example>` tag
     */
    public function locate(string $sourceRoot, string $name, string $pagePath, int $line): string
    {
        if (str_contains($name, '..') || str_starts_with($name, '/')) {
            throw new CompileError($pagePath, $line, sprintf('the example name "%s" leaves the source root', $name));
        }

        $twigFile = realpath("{$sourceRoot}/{$name}.html.twig");
        $phpFile = realpath("{$sourceRoot}/{$name}.php");

        if ($twigFile !== false && $phpFile !== false) {
            throw new CompileError($pagePath, $line, sprintf('the example "%1$s" is both %1$s.php and %1$s.html.twig: keep one', $name));
        }

        if ($twigFile !== false) {
            return $twigFile;
        }

        if ($phpFile === false) {
            throw new CompileError($pagePath, $line, sprintf('no example "%1$s": write %1$s.php or %1$s.html.twig', $name));
        }

        return $phpFile;
    }

    private function kindOf(mixed $value, string $file): ?ExampleKind
    {
        return match (true) {
            $value instanceof Component, $this->isComponentList($value) => ExampleKind::Schema,
            $value instanceof Closure && $this->takesTable($value) => ExampleKind::Table,
            $value instanceof Action => ExampleKind::Action,
            is_string($value) && $this->isDeclaredIn($value, Page::class, $file) => ExampleKind::Page,
            is_string($value) && $this->isDeclaredIn($value, Resource::class, $file) => ExampleKind::Resource,
            default => null,
        };
    }

    private function isComponentList(mixed $value): bool
    {
        return is_array($value)
            && $value !== []
            && array_is_list($value)
            && array_all($value, static fn(mixed $component): bool => $component instanceof Component);
    }

    private function takesTable(Closure $closure): bool
    {
        $type = (new ReflectionFunction($closure)->getParameters()[0] ?? null)?->getType();

        return $type instanceof ReflectionNamedType && is_a($type->getName(), Table::class, allow_string: true);
    }

    /**
     * @param class-string $parent
     */
    private function isDeclaredIn(string $class, string $parent, string $file): bool
    {
        return is_subclass_of($class, $parent)
            && new ReflectionClass($class)->getFileName() === $file;
    }
}

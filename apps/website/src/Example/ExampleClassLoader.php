<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

use LogicException;
use PhpParser\Error;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Sylament\Panels\Pages\Page;
use Sylament\Website\CompileError;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Throwable;

/**
 * Autoloads the classes example files declare, so a Page example is a class the kernel
 * can register before it boots, and requires every example file once.
 */
final class ExampleClassLoader
{
    /**
     * @var array<lowercase-string, array{class: class-string, file: string, parent: ?string, abstract: bool}>
     */
    private static array $classes = [];

    /**
     * @var array<string, mixed>
     */
    private static array $returned = [];

    private static bool $registered = false;

    private static ?string $sourceRoot = null;

    public static function register(string $sourceRoot): void
    {
        self::$sourceRoot = $sourceRoot;
        $parser = new ParserFactory()->createForHostVersion();
        $nodeFinder = new NodeFinder();

        foreach (new Finder()->files()->in($sourceRoot)->name('*.php')->sortByName() as $file) {
            $path = $file->getRealPath();

            if ($path === false) {
                throw new LogicException(sprintf('The example file %s does not exist.', $file->getPathname()));
            }

            try {
                $statements = $parser->parse($file->getContents()) ?? [];
            } catch (Error $error) {
                throw new CompileError($file->getRelativePathname(), $error->getStartLine(), $error->getRawMessage(), $error);
            }

            $statements = new NodeTraverser(new NameResolver())->traverse($statements);

            foreach ($nodeFinder->findInstanceOf($statements, ClassLike::class) as $classLike) {
                if ($classLike->namespacedName === null) {
                    continue;
                }

                /** @var class-string $class */
                $class = $classLike->namespacedName->toString();
                $key = mb_strtolower($class);

                if (isset(self::$classes[$key]) && self::$classes[$key]['file'] !== $path) {
                    throw new CompileError($file->getRelativePathname(), $classLike->getStartLine(), sprintf('the class %s is already declared in %s', $class, Path::makeRelative(self::$classes[$key]['file'], $sourceRoot)));
                }

                self::$classes[$key] = [
                    'class' => $class,
                    'file' => $path,
                    'parent' => $classLike instanceof Class_ ? $classLike->extends?->toString() : null,
                    'abstract' => $classLike instanceof Class_ && $classLike->isAbstract(),
                ];
            }
        }

        self::registerAutoloader();
    }

    /**
     * @return array<lowercase-string, array{class: class-string, file: string, parent: ?string, abstract: bool}> the parsed classes, each file relative to the source root
     */
    public static function exportMap(): array
    {
        $sourceRoot = self::$sourceRoot ?? throw new LogicException('No example classes are registered to export.');

        return array_map(
            static fn(array $entry): array => [...$entry, 'file' => Path::makeRelative($entry['file'], $sourceRoot)],
            self::$classes,
        );
    }

    /**
     * Registers an exported map instead of parsing, so the server never loads the parser.
     *
     * @param array<lowercase-string, array{class: class-string, file: string, parent: ?string, abstract: bool}> $map
     */
    public static function registerMap(string $sourceRoot, array $map): void
    {
        self::$sourceRoot = $sourceRoot;

        foreach ($map as $key => $entry) {
            self::$classes[$key] = [...$entry, 'file' => Path::join($sourceRoot, $entry['file'])];
        }

        self::registerAutoloader();
    }

    /**
     * Forgets every registered class, for a test that registers a second source root; the
     * autoloader stays and answers from whatever is registered next.
     */
    public static function reset(): void
    {
        self::$classes = [];
        self::$returned = [];
        self::$sourceRoot = null;
    }

    /**
     * Read from the parsed `extends` chain, so the container can register the pages without
     * requiring any other example file before the kernel boots.
     *
     * @return list<class-string<Page>>
     */
    public static function pageClasses(): array
    {
        $pages = [];

        foreach (self::$classes as ['class' => $class, 'abstract' => $abstract]) {
            if (! $abstract && self::extendsPage($class)) {
                $pages[] = $class;
            }
        }

        sort($pages);

        return $pages;
    }

    /**
     * Read from the registered files, never by including one: a test process boots docs kernels
     * on several source roots, each holding a copy of the class already declared from the first.
     *
     * @return list<class-string>
     */
    public static function classesIn(string $directory): array
    {
        $directory = realpath($directory) ?: throw new LogicException(sprintf('The directory %s does not exist.', $directory));
        $classes = [];

        foreach (self::$classes as ['class' => $class, 'file' => $file]) {
            if (Path::isBasePath($directory, $file)) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return $classes;
    }

    /**
     * Requires the example file the first time it is asked for, and answers what that
     * returned every time, so a file that declares a class is never required twice.
     *
     * A file outside `$sourceRoot`, or a missing one, is refused with a 400, since a live request carries the
     * example's name and a forged one must not include any other PHP file of the image.
     *
     * `$sourceRoot` must be a resolved path, as `public/index.php` and `bin/docs` pass it.
     */
    public static function requireOnce(string $file, string $sourceRoot): mixed
    {
        $root = realpath($sourceRoot);

        if ($root === false) {
            throw new LogicException(sprintf('The example source root %s does not exist.', $sourceRoot));
        }

        if (! Path::isBasePath($root, Path::canonicalize($file))) {
            throw new BadRequestHttpException('The example file lies outside the source root.');
        }

        $path = realpath($file);

        if ($path === false || ! Path::isBasePath($root, $path)) {
            throw new BadRequestHttpException('The example file does not exist inside the source root.');
        }

        if (! array_key_exists($path, self::$returned)) {
            self::$returned[$path] = (static fn(string $path): mixed => require $path)($path);
        }

        return self::$returned[$path];
    }

    private static function registerAutoloader(): void
    {
        if (! self::$registered) {
            spl_autoload_register(self::autoload(...));
            self::$registered = true;
        }
    }

    /**
     * @phpstan-assert-if-true class-string<Page> $class
     */
    private static function extendsPage(string $class): bool
    {
        $parent = self::$classes[mb_strtolower($class)]['parent'] ?? null;

        if ($parent === null) {
            return false;
        }

        if (isset(self::$classes[mb_strtolower($parent)])) {
            return self::extendsPage($parent);
        }

        return is_a($parent, Page::class, allow_string: true);
    }

    /**
     * A page class loads while the container compiles, before any page names its example, so a
     * throw there names the example file.
     */
    private static function autoload(string $class): void
    {
        $file = self::$classes[mb_strtolower($class)]['file'] ?? null;

        if ($file === null) {
            return;
        }

        $sourceRoot = self::$sourceRoot ?? throw new LogicException('The example classes autoload before any source root is registered.');

        try {
            self::requireOnce($file, $sourceRoot);
        } catch (Throwable $throwable) {
            if ($throwable instanceof CompileError) {
                throw $throwable;
            }

            throw new CompileError(
                Path::makeRelative($file, $sourceRoot),
                $throwable->getFile() === $file ? $throwable->getLine() : 0,
                str_replace($sourceRoot . '/', '', $throwable->getMessage()),
                $throwable,
            );
        }
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Source;

use LogicException;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use Sylament\Support\Components\ViewComponent;

use function dirname;

/**
 * The `getExtraTemplateData()` definitions that do not merge their parent's: each one a class-like declares must
 * return an array whose first item spreads `parent::getExtraTemplateData()`, save the root definition, which has no
 * parent to merge.
 */
final class ExtraTemplateData
{
    public const string ROOT = ViewComponent::class;

    private const string METHOD = 'getExtraTemplateData';

    /**
     * @param array<string, string> $sources PHP source by its path
     *
     * @return list<string> each definition that merges nothing, as `Class::getExtraTemplateData()`, and the root when
     *                      no source defines it, sorted
     */
    public static function violations(array $sources, string $root = self::ROOT): array
    {
        $parser = new ParserFactory()->createForHostVersion();
        $finder = new NodeFinder();
        $violations = [];
        $rootFound = false;

        foreach ($sources as $path => $source) {
            $statements = $parser->parse($source) ?? throw new LogicException(sprintf('%s could not be parsed.', $path));
            new NodeTraverser(new NameResolver())->traverse($statements);

            foreach ($finder->findInstanceOf($statements, ClassLike::class) as $classLike) {
                $method = $classLike->getMethod(self::METHOD);

                if (!$method instanceof ClassMethod) {
                    continue;
                }

                $class = $classLike->namespacedName?->toString() ?? throw new LogicException(sprintf('An anonymous class in %s defines %s().', $path, self::METHOD));

                if ($class === $root) {
                    $rootFound = true;

                    continue;
                }

                if (!self::spreadsParentFirst($method)) {
                    $violations[] = sprintf('%s::%s()', $class, self::METHOD);
                }
            }
        }

        if (!$rootFound) {
            $violations[] = sprintf('%s::%s() (the exempted root) is not defined', $root, self::METHOD);
        }

        sort($violations);

        return $violations;
    }

    /**
     * @return array<string, string> every package's shipped PHP source by its path
     */
    public static function shipped(): array
    {
        $packagesDirectory = dirname(__DIR__, 3) . '/packages';
        $sources = [];

        foreach (ShippedSource::files() as $file) {
            $sources[$file] = file_get_contents($packagesDirectory . '/' . $file) ?: throw new LogicException(sprintf('%s could not be read.', $file));
        }

        return $sources;
    }

    /**
     * Whether the method returns, and every `return` of its own returns an array whose first item spreads
     * `parent::getExtraTemplateData()`.
     */
    private static function spreadsParentFirst(ClassMethod $method): bool
    {
        $returns = self::ownReturns($method->stmts ?? []);

        return $returns !== [] && array_all($returns, static fn (Return_ $return): bool => $return->expr instanceof Array_
            && ($first = $return->expr->items[0] ?? null) instanceof ArrayItem
            && $first->unpack
            && $first->value instanceof StaticCall
            && $first->value->class instanceof Name
            && $first->value->class->toLowerString() === 'parent'
            && $first->value->name instanceof Identifier
            && $first->value->name->toLowerString() === mb_strtolower(self::METHOD));
    }

    /**
     * @param array<Node> $statements
     *
     * @return list<Return_> the `return` statements among them, outside any closure or function they declare
     */
    private static function ownReturns(array $statements): array
    {
        $visitor = new class extends NodeVisitorAbstract {
            /** @var list<Return_> */
            public array $returns = [];

            public function enterNode(Node $node): ?int
            {
                if ($node instanceof FunctionLike) {
                    return NodeVisitor::DONT_TRAVERSE_CHILDREN;
                }

                if ($node instanceof Return_) {
                    $this->returns[] = $node;
                }

                return null;
            }
        };

        new NodeTraverser($visitor)->traverse($statements);

        return $visitor->returns;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

use LogicException;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Nop;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use Sylament\Tables\Table;
use Sylament\Website\CompileError;

/**
 * The code shown beside a preview, sliced from the example file as its author wrote it. It reads
 * the file alone, never what the file returns, so an example shows the same code with or without
 * a preview.
 */
final readonly class ShownCode
{
    private Parser $parser;

    public function __construct()
    {
        $this->parser = new ParserFactory()->createForHostVersion();
    }

    /**
     * @param string $name the example's name, relative to the source root and without its extension, for an error
     */
    public function of(string $name, string $file): string
    {
        $source = file_get_contents($file);

        if ($source === false) {
            throw new LogicException(sprintf('Could not read %s.', $file));
        }

        if (str_ends_with($file, '.html.twig')) {
            return $source;
        }

        $uses = [];
        $classes = [];
        $declared = [];
        $returned = null;

        $parsed = $this->parser->parse($source) ?? [];
        new NodeTraverser(new NameResolver())->traverse($parsed);
        $namespace = null;

        foreach ($parsed as $statement) {
            if ($statement instanceof Namespace_ && $statement->name instanceof Name) {
                $namespace ??= $statement->name->toString();
            }
        }

        foreach ($this->topLevelStatements($parsed) as $statement) {
            if ($returned instanceof Return_) {
                throw new CompileError($name . '.php', $statement->getStartLine(), "nothing may follow the example's return: the shown code would differ from the preview");
            }

            if ($statement instanceof Use_ || $statement instanceof GroupUse) {
                $uses[] = $this->slice($source, $statement);
            } elseif ($statement instanceof ClassLike) {
                $classes[] = $this->slice($source, $statement, withComments: true);

                if ($statement->namespacedName instanceof Name) {
                    $declared[] = mb_strtolower($statement->namespacedName->toString());
                }
            } elseif ($statement instanceof Return_) {
                $returned = $statement;
            } elseif (! $statement instanceof Declare_ && ! $statement instanceof Nop) {
                throw new CompileError($name . '.php', $statement->getStartLine(), 'an example holds only declare, use, class-like declarations and one return: the shown code would differ from the preview');
            }
        }

        $shown = $classes;
        $expression = $returned?->expr;

        if ($this->isPlainList($expression)) {
            foreach ($expression->items as $item) {
                $shown[] = $this->slice($source, $item->value);
            }
        } elseif ($expression instanceof Expr && ! $this->namesDeclaredClass($expression, $declared)) {
            $shown[] = $this->slice($source, $this->takesTable($expression) ? $this->closureResult($name, $expression) : $expression);
        }

        if ($shown === []) {
            throw new LogicException(sprintf('The example %s shows no code.', $file));
        }

        return implode("\n\n", [
            ...($namespace === null ? [] : ["namespace {$namespace};"]),
            ...($uses === [] ? [] : [implode("\n", $uses)]),
            ...$shown,
        ]);
    }

    /**
     * Whether the expression is a non-empty list with neither a key nor a spread, which a schema example
     * returns for several components: each is shown on its own, as a single component is.
     *
     * @phpstan-assert-if-true Array_ $expression
     */
    private function isPlainList(?Expr $expression): bool
    {
        return $expression instanceof Array_
            && $expression->items !== []
            && array_all($expression->items, static fn(ArrayItem $item): bool => !$item->key instanceof Expr && ! $item->unpack && ! $item->byRef);
    }

    /**
     * Whether the expression is `X::class` of a class the file declares, which a page, a resource or a
     * panel provider returns: the class itself is the code to show.
     *
     * @param list<string> $declared the lowercased names of the classes the file declares
     */
    private function namesDeclaredClass(Expr $expression, array $declared): bool
    {
        return $expression instanceof ClassConstFetch
            && $expression->name instanceof Identifier
            && $expression->name->toLowerString() === 'class'
            && $expression->class instanceof Name
            && in_array(mb_strtolower($expression->class->toString()), $declared, true);
    }

    /**
     * Whether the expression is a closure whose first parameter is typed `Table`, a table example's shape,
     * read from the name alone, since autoloading it could require an example file.
     */
    private function takesTable(Expr $expression): bool
    {
        if (! $expression instanceof ArrowFunction && ! $expression instanceof Closure) {
            return false;
        }

        $type = ($expression->params[0] ?? null)?->type;

        return $type instanceof Name && $type->toLowerString() === mb_strtolower(Table::class);
    }

    /**
     * @param array<Stmt> $statements
     *
     * @return list<Stmt>
     */
    private function topLevelStatements(array $statements): array
    {
        $topLevel = [];

        foreach ($statements as $statement) {
            if ($statement instanceof Namespace_) {
                array_push($topLevel, ...$statement->stmts);
            } else {
                $topLevel[] = $statement;
            }
        }

        return $topLevel;
    }

    private function closureResult(string $name, Expr $closure): Expr
    {
        if ($closure instanceof ArrowFunction) {
            return $closure->expr;
        }

        if ($closure instanceof Closure && count($closure->stmts) === 1 && $closure->stmts[0] instanceof Return_ && $closure->stmts[0]->expr instanceof Expr) {
            return $closure->stmts[0]->expr;
        }

        throw new CompileError($name . '.php', $closure->getStartLine(), 'a table example returns a closure that only returns the configured table: fn (Table $table): Table => $table->…');
    }

    /**
     * The node's source, its continuation lines dedented by the indentation of the line it
     * starts on. The parser's positions count bytes, which `mb_strcut()` cuts by.
     */
    private function slice(string $source, Node $node, bool $withComments = false): string
    {
        $start = $node->getStartFilePos();
        $startLine = $node->getStartLine();

        if ($withComments && $node->getComments() !== []) {
            $start = min($start, $node->getComments()[0]->getStartFilePos());
            $startLine = min($startLine, $node->getComments()[0]->getStartLine());
        }

        $code = mb_strcut($source, $start, $node->getEndFilePos() - $start + 1);

        $line = explode("\n", $source)[$startLine - 1] ?? throw new LogicException(sprintf('The parser placed a node on line %d, past the end of the source.', $startLine));
        $indentation = mb_substr($line, 0, strspn($line, " \t"));

        if ($indentation === '') {
            return $code;
        }

        return implode("\n", array_map(
            static fn(string $codeLine): string => str_starts_with($codeLine, $indentation) ? mb_substr($codeLine, mb_strlen($indentation)) : $codeLine,
            explode("\n", $code),
        ));
    }
}

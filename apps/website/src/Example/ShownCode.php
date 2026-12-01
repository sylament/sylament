<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

use LogicException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Nop;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use Sylament\Website\CompileError;

/**
 * The code shown beside a preview, sliced from the example file as its author wrote it.
 */
final readonly class ShownCode
{
    private Parser $parser;

    public function __construct()
    {
        $this->parser = new ParserFactory()->createForHostVersion();
    }

    public function of(Example $example): string
    {
        $source = file_get_contents($example->file);

        if ($source === false) {
            throw new LogicException(sprintf('Could not read %s.', $example->file));
        }

        if ($example->kind === ExampleKind::Twig) {
            return $source;
        }

        $uses = [];
        $classes = [];
        $returned = null;

        $parsed = $this->parser->parse($source) ?? [];
        $namespace = null;

        foreach ($parsed as $statement) {
            if ($statement instanceof Namespace_ && $statement->name instanceof Name) {
                $namespace ??= $statement->name->toString();
            }
        }

        foreach ($this->topLevelStatements($parsed) as $statement) {
            if ($returned instanceof Return_) {
                throw new CompileError($example->name . '.php', $statement->getStartLine(), "nothing may follow the example's return: the shown code would differ from the preview");
            }

            if ($statement instanceof Use_ || $statement instanceof GroupUse) {
                $uses[] = $this->slice($source, $statement);
            } elseif ($statement instanceof ClassLike) {
                $classes[] = $this->slice($source, $statement, withComments: true);
            } elseif ($statement instanceof Return_) {
                $returned = $statement;
            } elseif (! $statement instanceof Declare_ && ! $statement instanceof Nop) {
                throw new CompileError($example->name . '.php', $statement->getStartLine(), 'an example holds only declare, use, class-like declarations and one return: the shown code would differ from the preview');
            }
        }

        $shown = $classes;

        if ($example->kind !== ExampleKind::Page && $returned?->expr instanceof Expr) {
            $shown[] = $this->slice($source, $example->kind === ExampleKind::Table ? $this->closureResult($example, $returned->expr) : $returned->expr);
        }

        if ($shown === []) {
            throw new LogicException(sprintf('The example %s shows no code.', $example->file));
        }

        return implode("\n\n", [
            ...($namespace === null ? [] : ["namespace {$namespace};"]),
            ...($uses === [] ? [] : [implode("\n", $uses)]),
            ...$shown,
        ]);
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

    private function closureResult(Example $example, Expr $closure): Expr
    {
        if ($closure instanceof ArrowFunction) {
            return $closure->expr;
        }

        if ($closure instanceof Closure && count($closure->stmts) === 1 && $closure->stmts[0] instanceof Return_ && $closure->stmts[0]->expr instanceof Expr) {
            return $closure->stmts[0]->expr;
        }

        throw new CompileError($example->name . '.php', $closure->getStartLine(), 'a table example returns a closure that only returns the configured table: fn (Table $table): Table => $table->…');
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
            static fn (string $codeLine): string => str_starts_with($codeLine, $indentation) ? mb_substr($codeLine, mb_strlen($indentation)) : $codeLine,
            explode("\n", $code),
        ));
    }
}

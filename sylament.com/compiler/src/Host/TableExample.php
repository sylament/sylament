<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use Closure;
use LogicException;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Hosts a table example: the closure its file returns configures the table.
 */
#[AsLiveComponent(name: 'Docs:TableExample', template: '@Docs/host/TableExample.html.twig')]
class TableExample implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

    /**
     * The example's name relative to the source root, never its absolute path, which the
     * page would publish.
     */
    #[LiveProp]
    public string $example = '';

    public function __construct(
        #[Autowire(param: 'sylament_docs.source_root')]
        private readonly string $sourceRoot,
    ) {
    }

    public function table(Table $table): Table
    {
        $configure = ExampleClassLoader::requireOnce("{$this->sourceRoot}/{$this->example}.php");

        if (! $configure instanceof Closure) {
            throw new LogicException(sprintf('The table example %s returns %s, not a closure.', $this->example, get_debug_type($configure)));
        }

        $configured = $configure($table);

        if (! $configured instanceof Table) {
            throw new LogicException(sprintf('The table example %s returns a closure that returns %s, not the table.', $this->example, get_debug_type($configured)));
        }

        return $configured;
    }
}

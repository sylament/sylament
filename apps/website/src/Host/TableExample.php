<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use Closure;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use LogicException;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\State\AssociationReader;
use Sylament\Schemas\State\RecordManager;
use Sylament\Schemas\State\Relationship;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Hosts a table example, with the filters form and action modals a table needs: the closure
 * its file returns configures the table, after the host sets the query of the fixture entity a
 * `record` example names, as a resource's list page sets its record query, or the relationship a
 * `relationship` example names, as a relation manager sets its owner's.
 */
#[AsLiveComponent(name: 'Docs:TableExample', template: '@Docs/host/TableExample.html.twig')]
final class TableExample implements InteractsWithActions, InteractsWithSchemas, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasTable;
    use KeepsWrites;

    /**
     * The example's name relative to the source root, never its absolute path, which the
     * page would publish.
     */
    #[LiveProp]
    public string $example = '';

    /**
     * The fixture entity whose records the table lists, by its short name (`Post`), or none.
     */
    #[LiveProp]
    public string $record = '';

    /**
     * The fixture entity's to-many association the table lists for the entity's first record,
     * as `<Entity>.<association>` (`Post.tags`), or none.
     */
    #[LiveProp]
    public string $relationship = '';

    public function __construct(
        #[Autowire(param: 'sylament_docs.source_root')]
        private readonly string $sourceRoot,
        private readonly ManagerRegistry $managerRegistry,
        private readonly AssociationReader $associationReader,
    ) {}

    /**
     * Only the table's own forms; the host declares none.
     */
    public function schemas(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        $configure = ExampleClassLoader::requireOnce("{$this->sourceRoot}/{$this->example}.php", $this->sourceRoot);

        if (! $configure instanceof Closure) {
            throw new LogicException(sprintf('The table example %s returns %s, not a closure.', $this->example, get_debug_type($configure)));
        }

        if ($this->record !== '') {
            $class = ExampleClassLoader::fixtureEntityClass($this->record) ?? throw new BadRequestHttpException('The record names no fixture entity.');

            $table->query(fn(): QueryBuilder => RecordManager::of($this->managerRegistry, $class)
                ->createQueryBuilder()
                ->select('record')
                ->from($class, 'record'));
        }

        if ($this->relationship !== '') {
            try {
                $relationship = FixtureRelationship::parse($this->relationship, $this->associationReader);
            } catch (InvalidArgumentException $exception) {
                throw new BadRequestHttpException('The relationship names no to-many association of a fixture entity.', $exception);
            }

            $table->relationship(fn(): Relationship => $relationship->ofFirstRecord($this->managerRegistry));
        }

        $configured = $configure($table);

        if (! $configured instanceof Table) {
            throw new LogicException(sprintf('The table example %s returns a closure that returns %s, not the table.', $this->example, get_debug_type($configured)));
        }

        return $configured;
    }
}

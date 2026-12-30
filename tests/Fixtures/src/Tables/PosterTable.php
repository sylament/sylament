<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Poster;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Stored {@see Poster}s in whatever columns a test gives it in {@see layOut()}, each row edited by its title and cover.
 */
#[AsLiveComponent(name: 'Tables:PosterTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class PosterTable implements InteractsWithActions, InteractsWithSchemas, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasTable;

    /**
     * @var (Closure(): array<Column>)|null
     */
    private static ?Closure $columns = null;

    private static bool $holdsItsRecords = false;

    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /**
     * @param Closure(): array<Column> $columns
     * @param bool                     $holdsItsRecords to give the rows as records() rather than as a query
     */
    public static function layOut(Closure $columns, bool $holdsItsRecords = false): void
    {
        self::$columns = $columns;
        self::$holdsItsRecords = $holdsItsRecords;
    }

    public function schemas(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        $columns = self::$columns ?? throw new LogicException('Give the table its columns with layOut() first.');

        $posters = $this->entityManager->getRepository(Poster::class);

        $table = self::$holdsItsRecords
            ? $table->records(static fn(): array => array_column(array_map(static fn(Poster $poster): array => [$poster->id, $poster], $posters->findAll()), 1, 0))
            : $table->query($posters->createQueryBuilder('poster'));

        return $table
            ->columns($columns())
            ->recordActions([EditAction::make()->schema([TextInput::make('title'), TextInput::make('cover')])]);
    }
}

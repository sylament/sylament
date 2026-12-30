<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Poster;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A live component a {@see PosterPage} draws beside itself, over the same stored posters: entries for the first of them
 * and columns for all.
 */
#[AsLiveComponent(name: 'Infolists:PosterChild', template: '@Fixtures/infolists/PosterChild.html.twig')]
class PosterChild implements InteractsWithActions, InteractsWithSchemas, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasTable;

    /**
     * @var (Closure(): array{array<Component>, array<Column>})|null
     */
    private static ?Closure $layout = null;

    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /**
     * @param Closure(): array{array<Component>, array<Column>} $layout its entries and its columns
     */
    public static function layOut(Closure $layout): void
    {
        self::$layout = $layout;
    }

    public function schemas(): array
    {
        return ['card'];
    }

    public function card(Schema $schema): Schema
    {
        $record = $this->entityManager->getRepository(Poster::class)->findOneBy([], ['id' => 'ASC']) ?? throw new LogicException('No poster is stored.');

        return $schema->record($record)->components($this->parts()[0]);
    }

    public function table(Table $table): Table
    {
        return $table->query($this->entityManager->getRepository(Poster::class)->createQueryBuilder('poster'))->columns($this->parts()[1]);
    }

    /**
     * @return array{array<Component>, array<Column>}
     */
    private function parts(): array
    {
        return (self::$layout ?? throw new LogicException('Give the child its parts with layOut() first.'))();
    }
}

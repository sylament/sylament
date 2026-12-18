<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables\Authorization;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Filters\Filter;
use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Larder jars under a toggleable label, a group, a reorder column and a `labeled` filter active by default, so the
 * column manager's trigger and apply button, the grouping and reordering triggers and the filters' trigger, apply and
 * remove-all buttons all render; the host denies every action that asks it for a default answer, its own `audit`
 * header action among them.
 */
#[AsLiveComponent(name: 'Tables:ClosedChromeLarderJarTable', template: '@Fixtures/tables/table.html.twig')]
class ClosedChromeLarderJarTable implements InteractsWithActions, InteractsWithSchemas, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function schemas(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar'))
            ->columns([
                TextColumn::make('label')->toggleable(),
            ])
            ->groups([Group::make('label')])
            ->reorderable('position')
            ->filters([
                Filter::make('labeled')->query(static fn(QueryBuilder $query): QueryBuilder => $query->andWhere("jar.label <> ''"))->default(),
            ])
            ->headerActions([Action::make('audit')]);
    }

    public function getDefaultActionAuthorizationResponse(Action $action): ?AccessDecision
    {
        return DenyResponse::make('closed', 'The table is closed.');
    }
}

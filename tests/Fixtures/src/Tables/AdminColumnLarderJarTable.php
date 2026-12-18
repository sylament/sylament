<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A table of larder jars whose position column, and the `restack` action a click on it mounts, only a
 * `ROLE_ADMIN` user sees; the action records the jar it restacked in the `HookLog`.
 */
#[AsLiveComponent(name: 'Tables:AdminColumnLarderJarTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class AdminColumnLarderJarTable implements InteractsWithActions, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly HookLog $hookLog,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar'))
            ->columns([
                TextColumn::make('label'),
                TextColumn::make('position')
                    ->visible(fn(): bool => $this->authorizationChecker->isGranted('ROLE_ADMIN'))
                    ->action(Action::make('restack')->action(function (LarderJar $record): void {
                        $this->hookLog->record("restack {$record->label}");
                    })),
            ]);
    }
}

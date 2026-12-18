<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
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
 * A table of larder jars whose row action group only a `ROLE_ADMIN` user sees; its `relabel` action asks for a
 * confirmation and records the jar it relabeled in the `HookLog`.
 */
#[AsLiveComponent(name: 'Tables:AdminGroupLarderJarTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class AdminGroupLarderJarTable implements InteractsWithActions, InteractsWithTable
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
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('relabel')
                        ->requiresConfirmation()
                        ->action(function (LarderJar $record): void {
                            $this->hookLog->record("relabel {$record->label}");
                        }),
                ])->visible(fn(): bool => $this->authorizationChecker->isGranted('ROLE_ADMIN')),
            ]);
    }
}

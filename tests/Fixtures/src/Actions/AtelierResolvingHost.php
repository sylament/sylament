<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Actions\CreateAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Tests\Fixtures\Entity\Atelier;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A plain host whose actions take the {@see Atelier} their `atelier` argument names, through the host's own query,
 * which lists no atelier named {@see self::UNLISTED}: `inspect`, authorized on every atelier but one named
 * {@see self::SEALED}, builds its heading from the record, fills a form from it and records the key it ran on in the
 * request's {@see HookLog}, `stamp` above it does the same with the record it inherits, and `copy` beside it is a
 * create-shaped child; `draft`, create-shaped too, replaces itself with `inspect`.
 */
#[AsLiveComponent(name: 'Actions:AtelierResolvingHost', template: '@Fixtures/actions/AtelierResolvingHost.html.twig')]
class AtelierResolvingHost implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    public const string SEALED = 'Sealed';

    public const string UNLISTED = 'Unlisted';

    public function __construct(
        private readonly HookLog $hookLog,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function schemas(): array
    {
        return [];
    }

    public function inspectAction(): Action
    {
        return Action::make('inspect')
            ->record(fn(array $arguments): ?Atelier => $this->atelier($arguments))
            ->authorize(static fn(?Atelier $record): bool => ($record instanceof Atelier) && ($record->name !== self::SEALED))
            ->modalHeading(static fn(Atelier $record): string => "Inspect atelier {$record->id}")
            ->schema([
                TextInput::make('name'),
            ])
            ->fillForm(static fn(Atelier $record): array => ['name' => $record->name])
            ->action(function (Atelier $record): void {
                $this->hookLog->record("inspect: {$record->id}");
            })
            ->registerModalActions([
                Action::make('stamp')
                    ->modalHeading(static fn(?Atelier $record): string => 'Stamp atelier ' . ($record instanceof Atelier ? $record->id : 'none'))
                    ->action(function (?Atelier $record): void {
                        $this->hookLog->record('stamp: ' . ($record instanceof Atelier ? $record->id : 'none'));
                    }),
                CreateAction::make('copy')->modalHeading('Copy'),
            ]);
    }

    public function draftAction(): CreateAction
    {
        return CreateAction::make('draft')
            ->record(fn(array $arguments): ?Atelier => $this->atelier($arguments))
            ->modalHeading('Draft')
            ->successNotificationTitle(null)
            ->action(function (Atelier $record): void {
                $this->replaceMountedAction('inspect', arguments: ['atelier' => $record->id]);
            });
    }

    /**
     * The listed atelier the `atelier` argument names, an absent or malformed one naming none.
     *
     * @param array<mixed> $arguments
     */
    private function atelier(array $arguments): ?Atelier
    {
        $key = $arguments['atelier'] ?? null;

        if (is_string($key) && ctype_digit($key)) {
            $key = (int) $key;
        }

        if (! is_int($key)) {
            return null;
        }

        $atelier = $this->entityManager->createQueryBuilder()
            ->select('atelier')
            ->from(Atelier::class, 'atelier')
            ->where('atelier.id = :id')
            ->andWhere('atelier.name <> :unlisted')
            ->setParameter('id', $key)
            ->setParameter('unlisted', self::UNLISTED)
            ->getQuery()
            ->getOneOrNullResult();

        return $atelier instanceof Atelier ? $atelier : null;
    }
}

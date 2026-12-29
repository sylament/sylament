<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\PositionalItems;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A host, a table's too, whose schema `form` draws a `remove` action per product, keyed by
 * position, and whose schema `picker` is a select of products with a `preview` action taking
 * the one picked. Its `review` action opens a modal whose `featured` section holds the first
 * product, whose `copied` section holds a copy of it made anew on each read, both with a
 * `remove` action, and whose `unanswered` section holds another such copy with a `remove`
 * whose `record()` answers null; writing its live `drop` field deletes the first product. Its `consult` action opens a modal holding the section its `section`
 * argument names, whose action reads `$mountedActions` in `record()`, `schema()` or
 * `visible()`, and `inquire` one whose action
 * asks in `record()` whether it has a schema. Every item action deletes its record and records
 * its name in the {@see HookLog}.
 */
#[AsLiveComponent(name: 'Actions:PositionalItemsHost', template: '@Fixtures/actions/PositionalItemsHost.html.twig')]
class PositionalItemsHost implements InteractsWithActions, InteractsWithSchemas, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasTable;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function __construct(
        private readonly HookLog $hookLog,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return array<string>
     */
    public function schemas(): array
    {
        return ['form', 'picker'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            PositionalItems::make([$this->removing(Action::make('remove'))])
                ->records(fn(): array => $this->products())
                ->key('items'),
        ]);
    }

    public function picker(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Select::make('product')
                ->options(fn(): array => array_column($this->products(), 'name', 'id'))
                ->suffixAction($this->removing(Action::make('preview')->record(fn(mixed $state): ?Product => is_numeric($state) ? $this->entityManager->find(Product::class, $state) : null))),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->query($this->entityManager->createQueryBuilder()->select('product')->from(Product::class, 'product'));
    }

    public function reviewAction(): Action
    {
        $copy = function (): ?Product {
            $first = $this->products()[0] ?? null;

            return $first === null ? null : clone $first;
        };

        return Action::make('review')
            ->schema([
                TextInput::make('drop')->live()->afterStateUpdated(function (): void {
                    $this->entityManager->remove($this->products()[0]);
                    $this->entityManager->flush();
                }),
                $this->holding('featured', fn(): ?Product => $this->products()[0] ?? null, Action::make('remove')),
                $this->holding('copied', $copy, Action::make('remove')),
                $this->holding('unanswered', $copy, Action::make('remove')->record(fn(): ?Product => null)),
            ]);
    }

    public function consultAction(): Action
    {
        $first = fn(): ?Product => $this->products()[0] ?? null;

        // One section a mount, so that resolving one action evaluates no other's closure.
        return Action::make('consult')
            ->schema(fn(array $arguments): array => [match ($arguments['section']) {
                'byRecord' => $this->holding('byRecord', $first, Action::make('byRecord')->record(fn(array $mountedActions): ?Product => self::rootName($mountedActions) === 'consult' ? $this->products()[1] ?? null : null)),
                'bySchema' => $this->holding('bySchema', $first, Action::make('bySchema')->schema(static fn(array $mountedActions): array => [TextInput::make(self::rootName($mountedActions) ?? 'orphan')])),
                default => $this->holding('byVisibility', $first, Action::make('byVisibility')->visible(static fn(array $mountedActions): bool => self::rootName($mountedActions) === 'consult')),
            }]);
    }

    public function inquireAction(): Action
    {
        return Action::make('inquire')
            ->schema([
                Section::make('Asking')
                    ->key('asking')
                    ->record(fn(): ?Product => $this->products()[0] ?? null)
                    ->components([
                        Action::make('asking')
                            ->record(function (self $liveComponent): ?Product {
                                $liveComponent->mountedActionHasSchema();

                                return null;
                            })
                            ->schema([TextInput::make('reason')])
                            ->action(function (): void {
                                $this->hookLog->record('asking');
                            }),
                    ]),
            ]);
    }

    /**
     * @param Closure(): ?Product $record
     */
    private function holding(string $key, Closure $record, Action $action): Section
    {
        return Section::make($key)->key($key)->record($record)->components([$this->removing($action)]);
    }

    /**
     * @param array<mixed> $mountedActions
     */
    private static function rootName(array $mountedActions): ?string
    {
        $root = $mountedActions[0] ?? null;

        return $root instanceof Action ? $root->getName() : null;
    }

    private function removing(Action $action): Action
    {
        return $action
            ->requiresConfirmation()
            ->action(function (Product $record): void {
                $this->hookLog->record("{$record->name} removed");
                $this->entityManager->remove($record);
                $this->entityManager->flush();
            });
    }

    /**
     * @return list<Product>
     */
    private function products(): array
    {
        return $this->entityManager->getRepository(Product::class)->findBy([], ['id' => 'ASC']);
    }
}

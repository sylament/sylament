<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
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
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A host, a table's too, whose schema `form` draws a `remove` action per product, keyed by
 * position. Its `review` action opens a modal whose `featured` section holds the first
 * product, with the same `remove` action and a `pick` one taking the product its `product`
 * argument names. Its `consult` action opens a modal whose section holds actions reading
 * `$mountedActions` in `record()`, `schema()` and `visible()`. Each of these actions deletes
 * its record and records its name in the {@see HookLog}.
 */
#[AsLiveComponent(name: 'Actions:PositionalItemsHost', template: '@Fixtures/actions/PositionalItemsHost.html.twig')]
class PositionalItemsHost implements InteractsWithActions, InteractsWithSchemas, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasTable;

    public function __construct(
        private readonly HookLog $hookLog,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return array<string>
     */
    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            PositionalItems::make([$this->removing(Action::make('remove'))])
                ->records(fn(): array => $this->products())
                ->key('items'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->query($this->entityManager->createQueryBuilder()->select('product')->from(Product::class, 'product'));
    }

    public function reviewAction(): Action
    {
        return Action::make('review')
            ->schema([
                Section::make('Featured')
                    ->key('featured')
                    ->record(fn(): ?Product => $this->products()[0] ?? null)
                    ->components([
                        $this->removing(Action::make('remove')),
                        $this->removing(Action::make('pick')->record(fn(array $arguments): ?Product => isset($arguments['product'])
                            ? $this->entityManager->find(Product::class, $arguments['product'])
                            : $this->products()[0] ?? null)),
                    ]),
            ]);
    }

    public function consultAction(): Action
    {
        return Action::make('consult')
            ->schema([
                Section::make('Consulted')
                    ->key('consulted')
                    ->record(fn(): ?Product => $this->products()[0] ?? null)
                    ->components([
                        $this->removing(Action::make('byRecord')->record(fn(array $mountedActions): ?Product => self::rootName($mountedActions) === 'consult' ? $this->products()[0] : null)),
                        $this->removing(Action::make('bySchema')->schema(static fn(array $mountedActions): array => [TextInput::make(self::rootName($mountedActions) ?? 'orphan')])),
                        $this->removing(Action::make('byVisibility')->visible(static fn(array $mountedActions): bool => self::rootName($mountedActions) === 'consult')),
                    ]),
            ]);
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

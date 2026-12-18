<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables\Authorization;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Tables\Columns\CheckboxColumn;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Columns\SelectColumn;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Columns\ToggleColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\ColumnKindSample;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Samples whose `flagged` boolean is edited by one of the four editable columns, each given the `authorize()`
 * call the `authorization` prop names: `none` calls nothing, `bool:true` and `bool:false` call it with that bool, a voter ability calls it with
 * that string, and `closure:<answer>` calls it with a closure that answers the named value.
 */
#[AsLiveComponent(name: 'Tables:EditableAuthorizationHost', template: '@Fixtures/tables/table.html.twig')]
class EditableHost implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

    #[LiveProp]
    public string $control = 'toggle';

    #[LiveProp]
    public string $authorization = 'none';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('sample')->from(ColumnKindSample::class, 'sample'))
            ->columns([$this->column()]);
    }

    private function column(): Column
    {
        $column = match ($this->control) {
            'checkbox' => CheckboxColumn::make('flagged'),
            'select' => SelectColumn::make('flagged')->options(['1' => 'Flagged', '0' => 'Clear']),
            'text' => TextInputColumn::make('body'),
            default => ToggleColumn::make('flagged'),
        };

        return match (true) {
            $this->authorization === 'none' => $column,
            str_starts_with($this->authorization, 'bool:') => $column->authorize($this->authorization === 'bool:true'),
            str_starts_with($this->authorization, 'closure:') => $column->authorize($this->answer(mb_substr($this->authorization, 8))),
            default => $column->authorize($this->authorization),
        };
    }

    private function answer(string $name): Closure
    {
        return match ($name) {
            'int' => static fn(): int => -1,
            'null' => static fn(): null => null,
            'vote' => static fn(): Vote => new Vote(),
            'uninitialized' => static fn(): AccessDecision => new AccessDecision(),
            'deny' => static fn(): DenyResponse => DenyResponse::make('sealed', 'Sealed'),
            'granted' => static fn(): bool => true,
            default => static fn(ColumnKindSample $record): bool => $record->body !== 'Sealed',
        };
    }
}

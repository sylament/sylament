<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use BackedEnum;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Infolists\Twig\InfolistsIconAlias;
use Sylament\Schemas\State\RecordManager;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasIconItems;
use Sylament\Support\Contracts\HasLabel;
use Sylament\Support\Enums\IconSize;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

class IconEntry extends Entry
{
    use CanWrap;
    use HasIconItems {
        getStateItems as private getIconStateItems;
    }

    protected string $template = '@SylamentInfolists/partials/IconEntry/index.html.twig';

    /**
     * What {@see isBooleanState()} answered, by record class.
     *
     * @var array<class-string, bool>
     */
    private array $booleanStatesByClass = [];

    /**
     * The items of {@see HasIconItems::getStateItems()}, an enum whose label is null named by its backing value.
     *
     * @return list<array{state: mixed, relatedRecord: object|null, icon: string|BackedEnum|Markup|null, color: string|array<int|string, string|int>|null, size: IconSize|string|null, alternative: ?string, url: ?string, tooltip: string|Markup|null}>
     */
    public function getStateItems(): array
    {
        return array_map(
            static function (array $item): array {
                $state = $item['state'];

                if ($item['alternative'] === null && $item['icon'] !== null && $state instanceof BackedEnum && $state instanceof HasLabel && $state->getLabel() === null) {
                    $item['alternative'] = (string) $state->value;
                }

                return $item;
            },
            $this->getIconStateItems(),
        );
    }

    public function canWrapByDefault(): bool
    {
        return true;
    }

    protected function getDefaultBooleanIcon(bool $state): string
    {
        return $state ? InfolistsIconAlias::COMPONENTS_ICON_ENTRY_TRUE : InfolistsIconAlias::COMPONENTS_ICON_ENTRY_FALSE;
    }

    protected function getBooleanIconText(bool $state): TranslatableInterface
    {
        return $state ? new TranslatableMessage('components.entries.icon.true', domain: 'sylament-infolists') : new TranslatableMessage('components.entries.icon.false', domain: 'sylament-infolists');
    }

    /**
     * Unset, the answer comes from the mapping of the field the entry is named after on the record its value is read
     * off: false for a `state()` of its own, for an array and for a record no Doctrine manager maps.
     */
    protected function isBooleanState(): bool
    {
        // Not getRecord(), which around an item that is an array, or a layout over one, answers the record further out.
        $record = $this->hasConstantState ? null : $this->getContainer()->getConstantState();

        if (!is_object($record) || !$this->managerRegistry instanceof ManagerRegistry) {
            return false;
        }

        // By class, since the clones of an entry in a list of records meet records of several.
        return $this->booleanStatesByClass[$record::class] ??= RecordManager::find($this->managerRegistry, $record::class)
            ?->getClassMetadata($record::class)
            ->getTypeOfField((string) $this->getName()) === 'boolean';
    }
}

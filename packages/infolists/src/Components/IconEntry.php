<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Infolists\Twig\InfolistsIconAlias;
use Sylament\Schemas\State\RecordManager;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasIconItems;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;

class IconEntry extends Entry
{
    use CanWrap;
    use HasIconItems;

    protected string $template = '@SylamentInfolists/partials/IconEntry/index.html.twig';

    /**
     * What {@see isBooleanState()} answered, by record class.
     *
     * @var array<class-string, bool>
     */
    private array $booleanStatesByClass = [];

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
     * Unset, the answer comes from the mapping of the field the entry is named after on the record it stands on: false
     * for an array and for a record no Doctrine manager maps.
     */
    protected function isBooleanState(): bool
    {
        $record = $this->getRecord();

        if (!is_object($record) || !$this->managerRegistry instanceof ManagerRegistry) {
            return false;
        }

        // By class, since the clones of an entry in a list of records meet records of several.
        return $this->booleanStatesByClass[$record::class] ??= RecordManager::find($this->managerRegistry, $record::class)
            ?->getClassMetadata($record::class)
            ->getTypeOfField((string) $this->getName()) === 'boolean';
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands\Concerns;

use Doctrine\ORM\Mapping\AssociationMapping;
use Doctrine\ORM\Mapping\InverseSideMapping;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Actions\AssociateAction;
use Sylament\Actions\AttachAction;
use Sylament\Actions\BulkActionGroup;
use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\DetachAction;
use Sylament\Actions\DetachBulkAction;
use Sylament\Actions\DissociateAction;
use Sylament\Actions\DissociateBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Commands\FileGenerators\RecordSchemaGenerator;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\RecordManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Component\String\Inflector\EnglishInflector;

use function Symfony\Component\String\u;

/**
 * What a relation manager and a related-records page generate for a to-many association: the actions Doctrine's
 * mapping calls for (attach and detach for a many-to-many, associate and dissociate for a one-to-many), the form and
 * the table, and the note about the owner's adder and remover.
 *
 * @internal
 */
trait GeneratesRelationshipTable
{
    abstract protected function getManagerRegistry(): ManagerRegistry;

    /**
     * @param class-string $recordClass the owner
     *
     * @throws RuntimeCommandException when the owner maps no such to-many association
     */
    protected function getToManyMapping(string $recordClass, string $relationship): AssociationMapping
    {
        $metadata = RecordManager::of($this->getManagerRegistry(), $recordClass)->getClassMetadata($recordClass);
        $mapping = $metadata->hasAssociation($relationship) ? $metadata->getAssociationMapping($relationship) : null;

        if ((! $mapping instanceof AssociationMapping) || (! $mapping->isToMany())) {
            $toMany = array_keys(array_filter($metadata->getAssociationMappings(), static fn (AssociationMapping $mapping): bool => $mapping->isToMany()));

            throw new RuntimeCommandException(sprintf('%s maps no to-many association "%s"; its to-many associations are: %s.', $recordClass, $relationship, ($toMany === []) ? 'none' : implode(', ', $toMany)));
        }

        return $mapping;
    }

    /**
     * Whether the manager attaches (a many-to-many) rather than associates (a one-to-many), as the options say or the
     * mapping decides.
     *
     * @throws RuntimeCommandException when both options are given
     */
    protected function isAttach(bool $attach, bool $associate, ConsoleStyle $io, AssociationMapping $mapping, string $relationship): bool
    {
        if ($attach && $associate) {
            throw new RuntimeCommandException('Pass --attach or --associate, not both.');
        }

        if ($attach || $associate) {
            return $attach;
        }

        $io->comment(sprintf('"%s" is a %s association, so it %s records.', $relationship, $mapping->isManyToMany() ? 'many-to-many' : 'one-to-many', $mapping->isManyToMany() ? 'attaches and detaches' : 'associates and dissociates'));

        return $mapping->isManyToMany();
    }

    /**
     * The stub placeholders and the classes to import for the manager's form, table and actions.
     *
     * @param class-string $recordClass the owner
     *
     * @return array{replacements: array<string, string>, uses: list<string>, notes: list<string>}
     *
     * @throws RuntimeCommandException when the related entity maps no field of the title attribute's name
     */
    protected function getRelationshipReplacements(string $recordClass, AssociationMapping $mapping, string $relationship, string $titleAttribute, bool $isAttach, bool $isGenerated): array
    {
        $relatedClass = $mapping->targetEntity;
        $relatedMetadata = RecordManager::of($this->getManagerRegistry(), $relatedClass)->getClassMetadata($relatedClass);

        if (! $relatedMetadata->hasField($titleAttribute)) {
            throw new RuntimeCommandException(sprintf('%s maps no "%s" field.', $relatedClass, $titleAttribute));
        }

        [$link, $unlink, $bulkUnlink] = $isAttach
            ? [AttachAction::class, DetachAction::class, DetachBulkAction::class]
            : [AssociateAction::class, DissociateAction::class, DissociateBulkAction::class];
        $line = static fn (string $action, string $indent): string => "\n{$indent}" . u($action)->afterLast('\\')->toString() . '::make(),';

        $form = ["            TextInput::make('{$titleAttribute}')\n                ->required()\n                ->maxLength(255),"];
        $table = ["                TextColumn::make('{$titleAttribute}')\n                    ->searchable(),"];
        $uses = [BulkActionGroup::class, CreateAction::class, DeleteAction::class, DeleteBulkAction::class, EditAction::class, Schema::class, Table::class, $link, $unlink, $bulkUnlink];
        $notes = $this->getAccessorNotes($recordClass, $relationship);

        if ($isGenerated) {
            $generated = new RecordSchemaGenerator($this->getManagerRegistry())->generate($relatedMetadata, u($relatedClass)->afterLast('\\')->toString(), ($mapping instanceof InverseSideMapping) ? [$mapping->mappedBy] : []);
            $form = $generated['form'];
            $table = $generated['table'];
            $uses = [...$uses, ...$generated['uses']];
            $notes = [...$notes, ...$generated['notes']];
        } else {
            $uses = [...$uses, TextInput::class, TextColumn::class];
        }

        return [
            'replacements' => [
                '{{ form_components }}' => implode("\n", ($form === []) ? ['            //'] : $form),
                '{{ table_columns }}' => implode("\n", ($table === []) ? ['                //'] : $table),
                '{{ record_title_attribute }}' => $titleAttribute,
                '{{ relationship }}' => $relationship,
                '{{ header_actions }}' => $line($link, '                '),
                '{{ record_actions }}' => $line($unlink, '                '),
                '{{ bulk_actions }}' => $line($bulkUnlink, '                    '),
            ],
            'uses' => $uses,
            'notes' => $notes,
        ];
    }

    /**
     * A collection-valued association is written through its owner's adder and remover, so a record the generated
     * actions attach or associate is lost without them.
     *
     * @param class-string $recordClass
     *
     * @return list<string>
     */
    private function getAccessorNotes(string $recordClass, string $relationship): array
    {
        $singulars = new EnglishInflector()->singularize(u($relationship)->camel()->title()->toString());
        $missing = array_values(array_filter(['add', 'remove'], static fn (string $prefix): bool => ! array_any($singulars, static fn (string $singular): bool => method_exists($recordClass, $prefix . $singular))));
        $missing = array_map(static fn (string $prefix): string => $prefix . $singulars[0], $missing);

        return ($missing === []) ? [] : [sprintf('%s has no %s: a to-many association is written through its adder and remover, so add them or the records the actions attach are not saved.', $recordClass, implode(' and no ', array_map(static fn (string $method): string => "{$method}()", $missing)))];
    }
}

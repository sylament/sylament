<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Source;

use ReflectionException;
use ReflectionProperty;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\Checkbox;
use Sylament\Forms\Components\CheckboxList;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\FileUpload;
use Sylament\Forms\Components\FusedGroup;
use Sylament\Forms\Components\Hidden;
use Sylament\Forms\Components\KeyValue;
use Sylament\Forms\Components\Radio;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TagsInput;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\Toggle;
use Sylament\Panels\Auth\Concerns\HasUserClass;
use Sylament\Panels\Pages\Concerns\HasSubNavigation;
use Sylament\Panels\Pages\Concerns\HasTopbar;
use Sylament\Panels\Pages\Concerns\HasUnsavedDataChangesAlert;
use Sylament\Panels\Pages\Concerns\InteractsWithHeaderActions;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Pages\Enums\SubNavigationPosition;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Resources\Concerns\InteractsWithRelationshipTable;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\Resource\Concerns\BelongsToParent;
use Sylament\Panels\Resources\Resource\Concerns\HasAuthorization;
use Sylament\Panels\Resources\Resource\Concerns\HasBreadcrumbs;
use Sylament\Panels\Resources\Resource\Concerns\HasGlobalSearch;
use Sylament\Schemas\Components\Actions;
use Sylament\Schemas\Components\EmbeddedSchema;
use Sylament\Schemas\Components\Fieldset;
use Sylament\Schemas\Components\Flex;
use Sylament\Schemas\Components\Grid;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Html;
use Sylament\Schemas\Components\Icon;
use Sylament\Schemas\Components\LiveComponent;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;
use Sylament\Schemas\Schema;
use Sylament\Support\Components\ViewComponent;
use Sylament\Support\Enums\Alignment;
use Sylament\Support\Enums\IconPosition;
use Sylament\Support\Enums\Width;
use Sylament\Tables\Columns\CheckboxColumn;
use Sylament\Tables\Columns\ColorColumn;
use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Columns\SelectColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Columns\ToggleColumn;
use Sylament\Tables\Table;
use Twig\Markup;

/**
 * The protected properties an application is documented to redeclare (`docs/internals/stability.md`, row P4b), each
 * with the class or trait that declares it, whether it is static, and its type. PHP property types are invariant, so
 * a change to one of them fatals every application class that redeclares the property; changing the list is the
 * deliberate edit such a change takes.
 */
final class RedeclarableProperties
{
    /**
     * As class or trait, property name, static, type.
     *
     * @var list<array{class-string, string, bool, string}>
     */
    public const array PINNED = [
        [ActionGroup::class, 'template', false, 'string'],
        [Checkbox::class, 'template', false, 'string'],
        [CheckboxList::class, 'template', false, 'string'],
        [DateTimePicker::class, 'template', false, 'string'],
        [FileUpload::class, 'template', false, 'string'],
        [FusedGroup::class, 'template', false, 'string'],
        [Hidden::class, 'template', false, 'string'],
        [KeyValue::class, 'template', false, 'string'],
        [Radio::class, 'template', false, 'string'],
        [Select::class, 'template', false, 'string'],
        [TagsInput::class, 'template', false, 'string'],
        [TextInput::class, 'template', false, 'string'],
        [Textarea::class, 'template', false, 'string'],
        [Toggle::class, 'template', false, 'string'],
        [HasUserClass::class, 'userClass', false, 'string'],
        [HasSubNavigation::class, 'subNavigationPosition', true, '?' . SubNavigationPosition::class],
        [HasTopbar::class, 'hasTopbar', false, 'bool'],
        [HasUnsavedDataChangesAlert::class, 'hasUnsavedDataChangesAlert', false, '?bool'],
        [InteractsWithHeaderActions::class, 'headerActionsAlignment', false, '?' . Alignment::class],
        [Dashboard::class, 'navigationSort', true, '?int'],
        [Dashboard::class, 'routePath', true, 'string'],
        [Page::class, 'activeNavigationIcon', true, 'string|BackedEnum|null'],
        [Page::class, 'heading', false, '?string'],
        [Page::class, 'isDiscovered', true, 'bool'],
        [Page::class, 'layout', true, 'string'],
        [Page::class, 'maxContentWidth', false, Width::class . '|string|null'],
        [Page::class, 'navigationBadgeTooltip', true, 'string|' . Markup::class . '|null'],
        [Page::class, 'navigationGroup', true, 'string|UnitEnum|null'],
        [Page::class, 'navigationIcon', true, 'string|BackedEnum|null'],
        [Page::class, 'navigationLabel', true, '?string'],
        [Page::class, 'navigationParentItem', true, '?string'],
        [Page::class, 'navigationSort', true, '?int'],
        [Page::class, 'shouldRegisterNavigation', true, 'bool'],
        [Page::class, 'slug', true, '?string'],
        [Page::class, 'subheading', false, '?string'],
        [Page::class, 'template', false, 'string'],
        [Page::class, 'title', true, '?string'],
        [SimplePage::class, 'layout', true, 'string'],
        [SimplePage::class, 'shouldRegisterNavigation', true, 'bool'],
        [SimplePage::class, 'template', false, 'string'],
        [InteractsWithRelationshipTable::class, 'relatedResource', true, '?string'],
        [InteractsWithRelationshipTable::class, 'relationship', true, 'string'],
        [InteractsWithRelationshipTable::class, 'relationshipTitle', true, '?string'],
        [InteractsWithRelationshipTable::class, 'shouldCheckPolicyExistence', true, 'bool'],
        [InteractsWithRelationshipTable::class, 'shouldSkipAuthorization', true, 'bool'],
        [CreateRecord::class, 'template', false, 'string'],
        [EditRecord::class, 'template', false, 'string'],
        [ListRecords::class, 'template', false, 'string'],
        [ManageRelatedRecords::class, 'template', false, 'string'],
        [\Sylament\Panels\Resources\Pages\Page::class, 'breadcrumb', true, '?string'],
        [\Sylament\Panels\Resources\Pages\Page::class, 'resource', true, 'string'],
        [RelationManager::class, 'badge', true, '?string'],
        [RelationManager::class, 'badgeColor', true, '?string'],
        [RelationManager::class, 'badgeTooltip', true, 'string|' . Markup::class . '|null'],
        [RelationManager::class, 'icon', true, 'string|BackedEnum|null'],
        [RelationManager::class, 'iconPosition', true, IconPosition::class],
        [RelationManager::class, 'template', false, 'string'],
        [RelationManager::class, 'title', true, '?string'],
        [Resource::class, 'activeNavigationIcon', true, 'string|BackedEnum|null'],
        [Resource::class, 'isDiscovered', true, 'bool'],
        [Resource::class, 'navigationBadgeTooltip', true, 'string|' . Markup::class . '|null'],
        [Resource::class, 'navigationGroup', true, 'string|UnitEnum|null'],
        [Resource::class, 'navigationIcon', true, 'string|BackedEnum|null'],
        [Resource::class, 'navigationLabel', true, '?string'],
        [Resource::class, 'navigationParentItem', true, '?string'],
        [Resource::class, 'navigationSort', true, '?int'],
        [Resource::class, 'pluralRecordLabel', true, '?string'],
        [Resource::class, 'recordClass', true, '?string'],
        [Resource::class, 'recordLabel', true, '?string'],
        [Resource::class, 'recordRouteKeyName', true, '?string'],
        [Resource::class, 'recordTitleAttribute', true, '?string'],
        [Resource::class, 'shouldRegisterNavigation', true, 'bool'],
        [Resource::class, 'slug', true, '?string'],
        [Resource::class, 'subNavigationPosition', true, '?' . SubNavigationPosition::class],
        [BelongsToParent::class, 'parentResource', true, '?string'],
        [HasAuthorization::class, 'shouldCheckPolicyExistence', true, 'bool'],
        [HasAuthorization::class, 'shouldSkipAuthorization', true, 'bool'],
        [HasBreadcrumbs::class, 'breadcrumb', true, '?string'],
        [HasGlobalSearch::class, 'globalSearchResultsLimit', true, 'int'],
        [HasGlobalSearch::class, 'globalSearchSort', true, '?int'],
        [HasGlobalSearch::class, 'isGlobalSearchForcedCaseInsensitive', true, '?bool'],
        [HasGlobalSearch::class, 'isGloballySearchable', true, 'bool'],
        [HasGlobalSearch::class, 'shouldSplitGlobalSearchTerms', true, '?bool'],
        [Actions::class, 'template', false, 'string'],
        [EmbeddedSchema::class, 'template', false, 'string'],
        [Fieldset::class, 'template', false, 'string'],
        [Flex::class, 'template', false, 'string'],
        [Grid::class, 'template', false, 'string'],
        [Group::class, 'template', false, 'string'],
        [Html::class, 'template', false, 'string'],
        [Icon::class, 'template', false, 'string'],
        [LiveComponent::class, 'template', false, 'string'],
        [Section::class, 'template', false, 'string'],
        [Tabs::class, 'template', false, 'string'],
        [Tab::class, 'template', false, 'string'],
        [Text::class, 'template', false, 'string'],
        [Wizard::class, 'template', false, 'string'],
        [Step::class, 'template', false, 'string'],
        [Schema::class, 'template', false, 'string'],
        [ViewComponent::class, 'template', false, 'string'],
        [CheckboxColumn::class, 'template', false, 'string'],
        [ColorColumn::class, 'template', false, 'string'],
        [IconColumn::class, 'template', false, 'string'],
        [ImageColumn::class, 'template', false, 'string'],
        [SelectColumn::class, 'template', false, 'string'],
        [TextColumn::class, 'template', false, 'string'],
        [TextInputColumn::class, 'template', false, 'string'],
        [ToggleColumn::class, 'template', false, 'string'],
        [Table::class, 'template', false, 'string'],
    ];

    /**
     * @param list<array{class-string, string, bool, string}> $pinned
     *
     * @return list<string> each pinned property that is no longer a protected property of its class or trait with
     *                      its pinned staticness and type, or that is final (`private(set)` makes a property final),
     *                      saying what it found
     */
    public static function drift(array $pinned): array
    {
        $drift = [];

        foreach ($pinned as [$class, $name, $static, $type]) {
            try {
                $property = new ReflectionProperty($class, $name);
            } catch (ReflectionException) {
                $drift[] = sprintf('%s::$%s is not declared.', $class, $name);

                continue;
            }

            $found = sprintf(
                '%s%s %s',
                $property->isProtected() ? 'protected' : 'not protected',
                $property->isStatic() ? ' static' : '',
                $property->hasType() ? (string) $property->getType() : 'untyped',
            );
            $expected = sprintf('protected%s %s', $static ? ' static' : '', $type);

            if ($property->isFinal()) {
                $drift[] = sprintf('%s::$%s is final, so an application cannot redeclare it.', $class, $name);
            } elseif ($property->getDeclaringClass()->getName() !== $class) {
                $drift[] = sprintf('%s::$%s is declared on %s.', $class, $name, $property->getDeclaringClass()->getName());
            } elseif (self::normalized($found) !== self::normalized($expected)) {
                $drift[] = sprintf('%s::$%s is %s, pinned as %s.', $class, $name, $found, $expected);
            }
        }

        return $drift;
    }

    /**
     * The declaration with its type's members sorted and `?T` read as `T|null`, since reflection may order a union
     * differently from its source.
     */
    private static function normalized(string $declaration): string
    {
        $space = (int) mb_strrpos($declaration, ' ');
        $type = mb_substr($declaration, $space + 1);
        $members = explode('|', str_starts_with($type, '?') ? mb_substr($type, 1) . '|null' : $type);
        sort($members);

        return mb_substr($declaration, 0, $space) . ' ' . implode('|', $members);
    }
}

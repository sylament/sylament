<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Pages;

use BackedEnum;
use Closure;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ViewAction;
use Sylament\Notifications\Notification;
use Sylament\Panels\Pages\Concerns\HasUnsavedDataChangesAlert;
use Sylament\Panels\Resources\Pages\Concerns\HasRelationManagers;
use Sylament\Panels\Resources\Pages\Concerns\InteractsWithRecord;
use Sylament\Panels\Twig\PanelsIconAlias;
use Sylament\Schemas\Components\EmbeddedSchema;
use Sylament\Schemas\Schema;
use Sylament\Support\Enums\Operation;
use Sylament\Support\Exceptions\Halt;
use Sylament\Support\Icons\IconManager;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

abstract class EditRecord extends Page
{
    use HasRelationManagers;
    use HasUnsavedDataChangesAlert;
    use InteractsWithRecord;

    protected string $template = '@SylamentPanels/partials/EditRecord/index.html.twig';

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    /**
     * @internal
     */
    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->getResourceInstance()->getEntityManager();
    }

    /**
     * @param array<string, string> $parentRecords
     *
     * @throws AccessDeniedHttpException when the page refuses the signed-in user
     * @throws AccessDeniedException     when an `authorizeAccess()` override refuses through security-core's own exception
     */
    public function mount(int|string $record, array $parentRecords = []): void
    {
        $this->mountRecord($record, $parentRecords);

        // Security: the check runs before the fill, so a refused user's load runs no fill hook.
        $this->authorizeAccessOnce();

        $this->fillForm();
        $this->rememberData();
    }

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $schema = $this->getSchema('form');
        $schema->fill($this->mutateFormDataBeforeFill($schema->getStateFromRecord($this->getRecord())));

        $this->callHook('afterFill');
    }

    public function form(Schema $schema): Schema
    {
        $resource = $this->getResourceInstance();

        return $resource->form(
            $schema
                ->statePath('data')
                ->record($this->getRecord())
                ->operation(Operation::Edit->value),
        );
    }

    /**
     * The relation managers this record shows, in the one component the four
     * arms answer with. The form chrome stays in the template, so this is
     * narrower than Filament's `content()`, which owns the whole page body.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getRelationManagersContentComponent(),
        ]);
    }

    /**
     * @return array<string>
     */
    public function schemas(): array
    {
        return [
            'form',
        ];
    }

    /**
     * Whether the signed-in user may edit the record under `record`: never without a record object, else the resource's
     * edit response (`getEditAuthorizationResponse()`), in place of the base's record ladder, so the band hides the page
     * from a user who may only view the record, and a `canEdit()` override can only deny. An override reads its record
     * from the parameters, never `getRecord()`.
     *
     * @param array<string, mixed> $parameters
     */
    public function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return is_object($record) && $this->getResourceInstance()->getEditAuthorizationResponse($record)->isGranted;
    }

    /**
     * @throws AccessDeniedHttpException when the resource refuses `update` on the record
     * @throws AccessDeniedException     when an override refuses through security-core's own exception
     */
    protected function authorizeAccess(): void
    {
        $this->getResourceInstance()->authorizeEdit($this->getRecord());
    }

    /**
     * @throws AccessDeniedHttpException when the resource refuses `update` on the record
     * @throws AccessDeniedException     when an `authorizeAccess()` override refuses through security-core's own exception
     */
    #[LiveAction]
    public function save(): ?RedirectResponse
    {
        // Security: an onUpdated hook runs after the request's access check, so the write asks again.
        $this->authorizeAccess();

        $schema = $this->getSchema('form');

        try {
            $this->callHook('beforeValidate');

            // Filament's order: `beforeSave` fires inside the state read, before the
            // mutator below — normalizing it would be a silent divergence.
            $state = $schema->getState(afterValidate: function (): void {
                $this->callHook('afterValidate');
                $this->callHook('beforeSave');
            });

            $data = $this->mutateFormDataBeforeSave($state);

            $this->refuseUnmappedFormData($schema, $state, $data);

            $schema->setAssociationReader($schema->getAssociationReader()->withEntityManager($this->getEntityManager()));

            $this->handleRecordUpdate($schema->getData($data));

            $schema->loadStateFromRelationships();

            $this->callHook('afterSave');
        } catch (Halt) {
            return null;
        }

        $this->rememberData();

        $this->getSavedNotification()?->send();

        $redirectUrl = $this->getRedirectUrl();

        return $redirectUrl === null ? null : new RedirectResponse($redirectUrl);
    }

    /**
     * @return list<string>
     */
    public function getPageClasses(): array
    {
        return [
            'sy-pa-resource-edit-record-page',
            'sy-pa-resource-' . str_replace('/', '-', $this->getResourceInstance()->getSlug()),
            'sy-pa-resource-record-' . $this->getRecordKey(),
        ];
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return Action::make('save')
            ->label(new TranslatableMessage('resources.pages.edit_record.form.actions.save.label', [], 'sylament-panels'))
            ->submit($this->getSubmitFormLiveComponentMethodName());
    }

    /**
     * Filament's cancel is a client-side history-back the port has no seam for,
     * so it links to the listing instead — form-actions.md.
     */
    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label(new TranslatableMessage('resources.pages.edit_record.form.actions.cancel.label', [], 'sylament-panels'))
            ->color('gray')
            ->url($this->getResourceInstance()->getIndexUrl([...$this->parentRecords]));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $data;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $data;
    }

    /**
     * A create modal on a record page is anonymous.
     *
     * @return object|array<string, mixed>|null
     */
    public function getDefaultActionRecord(Action $action): object|array|null
    {
        if ($action instanceof CreateAction || $this->record === null) {
            return null;
        }

        return $this->getRecord();
    }

    public function getDefaultActionRecordTitle(Action $action): ?string
    {
        return $this->getRecordTitle();
    }

    public function getDefaultActionSuccessRedirectUrl(Action $action): ?string
    {
        return $action instanceof DeleteAction ? $this->getResourceInstance()->getIndexUrl([...$this->parentRecords]) : null;
    }

    public function getDefaultActionSchemaResolver(Action $action): ?Closure
    {
        $resource = $this->getResourceInstance();

        return match (true) {
            $action instanceof CreateAction => $resource->form(...),
            // The page's own edit modal is the page's own form: one tree, one
            // state path, so the two views cannot drift apart.
            $action instanceof EditAction => static fn(Schema $schema): Schema => $schema->components([EmbeddedSchema::make('form')]),
            $action instanceof ViewAction => fn(Schema $schema): Schema => $resource->infolist($resource->form($schema)),
            default => null,
        };
    }

    /**
     * Answers for the top frame, exactly as Filament's frame-agnostic hook
     * does. Reading the mounted action here is safe only because the seed's
     * record closure is lazy — an eager read during resolution would re-enter
     * the action cache.
     *
     * @return object|array<string, mixed>|string|null
     */
    protected function getMountedActionSchemaRecord(): object|array|string|null
    {
        if ($this->getMountedAction() instanceof CreateAction || $this->record === null) {
            return $this->getResourceInstance()->getRecordClass();
        }

        return $this->getRecord();
    }

    public static function getNavigationLabel(): string|Markup|TranslatableInterface
    {
        return filled(static::$navigationLabel)
            ? static::$navigationLabel
            : new TranslatableMessage('resources.pages.edit_record.navigation_label', [], 'sylament-panels');
    }

    public static function getNavigationIcon(): string|BackedEnum|Markup|Closure|null
    {
        return static::$navigationIcon
            ?? static fn(IconManager $icons): string|BackedEnum|Markup => $icons->resolve(PanelsIconAlias::RESOURCES_PAGES_EDIT_RECORD_NAVIGATION_ITEM) ?? 'heroicons:pencil-square';
    }

    public function getTitle(): string|Markup
    {
        return static::$title ?? new TranslatableMessage('resources.pages.edit_record.title', ['label' => $this->getRecordTitle()], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getBreadcrumb(): string
    {
        return static::$breadcrumb ?? new TranslatableMessage('resources.pages.edit_record.breadcrumb', [], 'sylament-panels')->trans($this->getTranslator());
    }

    protected function handleRecordUpdate(object $record): object
    {
        $entityManager = $this->getEntityManager();

        $entityManager->persist($record);
        $entityManager->flush();

        return $record;
    }

    /**
     * Refuse by name every path `mutateFormDataBeforeSave()` added to the
     * validated state that no component of the form maps, which the mapping
     * would drop.
     *
     * @param array<string, mixed> $state the validated state the hook was handed
     * @param array<string, mixed> $data  the hook's answer
     *
     * @throws LogicException when the hook added a path no component of the form maps
     */
    private function refuseUnmappedFormData(Schema $schema, array $state, array $data): void
    {
        $paths = $schema->findUnmappedAdditions($state, $data);

        if ($paths === []) {
            return;
        }

        throw new LogicException(sprintf(
            'The %s added [%s] in %s, but no component of its %s maps those paths, so the default write would drop them. Map each with a component — a Hidden one for a value the user should not type, with required(false) where the record would otherwise require it — or %s.',
            sprintf('resource page [%s]', static::class),
            implode(', ', $paths),
            'mutateFormDataBeforeSave()',
            'form',
            'set it on the record in handleRecordUpdate()',
        ));
    }

    protected function getSavedNotification(): ?Notification
    {
        $title = $this->translateText($this->getSavedNotificationTitle());

        if (blank($title)) {
            return null;
        }

        return Notification::make()
            ->success()
            ->title($title);
    }

    protected function getSavedNotificationTitle(): string|TranslatableInterface|null
    {
        return new TranslatableMessage('resources.pages.edit_record.notifications.saved.title', [], 'sylament-panels');
    }

    /**
     * Where a save leaves for: nowhere while the page's `authorizeAccess()` still lets the user in; else the view page
     * when they may view the record; else the index.
     */
    protected function getRedirectUrl(): ?string
    {
        try {
            $this->authorizeAccess();

            return null;
        } catch (AccessDeniedException|HttpExceptionInterface) {
            // A save that revoked the user's own access leaves the page rather than failing.
        }

        $resource = $this->getResourceInstance();

        if ($resource->hasPage('view') && $resource->canView($this->getRecord())) {
            return $resource->getUrl('view', [...$this->parentRecords, 'record' => $this->getRecordKey()]);
        }

        return $resource->getIndexUrl([...$this->parentRecords]);
    }
}

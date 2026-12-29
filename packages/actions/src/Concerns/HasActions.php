<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Closure;
use LogicException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use Sylament\Actions\Action;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Actions\Enums\ActionStatus;
use Sylament\Actions\Exceptions\ActionNotResolvableException;
use Sylament\Actions\RateLimiting\ActionRateLimiter;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Relationship;
use Sylament\Support\Exceptions\Cancel;
use Sylament\Support\Exceptions\Halt;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Contracts\InteractsWithTable;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\RateLimiter\Exception\RateLimitExceededException;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Throwable;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

trait HasActions
{
    use ComponentToolsTrait;

    /**
     * @var array<int, array{name: string, arguments: array<string, mixed>, context: array<string, mixed>}>
     */
    #[LiveProp(dehydrateWith: 'dehydrateMountedActions')]
    public array $mountedActions = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    #[LiveProp(writable: true)]
    public array $mountedActionsData = [];

    #[LiveProp]
    public ?string $actionsHostId = null;

    protected int $mountActionNestingLevel = 0;

    /**
     * @internal
     */
    protected bool $hasRenderedActionModals = false;

    /**
     * @var array<string, Action>
     */
    protected array $cachedActions = [];

    /**
     * @var array<Action>|null
     */
    protected ?array $cachedMountedActions = null;

    /**
     * The frames resolved so far while a stack resolves, which the getters answer meanwhile, so a closure reading
     * the stack does not start resolving it again.
     *
     * @internal
     *
     * @var array<Action>|null
     */
    protected ?array $resolvingMountedActions = null;

    /**
     * @internal
     *
     * @var array<int, bool>
     */
    protected array $cachedMountedActionHasSchema = [];

    /**
     * @internal the service `setActionRateLimiter()` injects
     */
    protected ?ActionRateLimiter $actionRateLimiter = null;

    private ?Action $tableRowBoundAction = null;

    private ?string $tableRowBoundRecordKey = null;

    /**
     * @internal
     */
    #[Required]
    public function setActionRateLimiter(ActionRateLimiter $actionRateLimiter): void
    {
        $this->actionRateLimiter = $actionRateLimiter;
    }

    /**
     * @param array<string, mixed> $arguments
     * @param array<string, mixed> $context
     */
    #[LiveAction]
    public function mountAction(
        #[LiveArg] string $name,
        #[LiveArg] array $arguments = [],
        #[LiveArg] array $context = [],
    ): mixed {
        $this->mountActionNestingLevel++;

        try {
            $this->mountedActions[] = [
                'name' => $name,
                'arguments' => $arguments,
                'context' => $context,
            ];

            $this->mountedActionsData[array_key_last($this->mountedActions)] = [];

            $action = $this->getMountedAction();

            if ($action === null || $action->isDisabled() || (filled($action->getUrl()) && ! $action->isLiveComponentClickHandlerEnabled())) {
                $this->unmountAction(cancelParentActions: false);

                return null;
            }

            try {
                if ($action->hasAuthorizationNotification() && ! ($response = $action->getAuthorizationResponseWithMessage())->isGranted) {
                    $action->sendUnauthorizedNotification($response);

                    throw new Cancel();
                }

                $hasSchema = $this->mountedActionHasSchema($action);

                if ($hasSchema) {
                    $action->callBeforeFormFilled();
                }

                $schema = $this->getMountedActionSchema(mountedAction: $action);

                $action->mount([
                    'form' => $schema,
                    'schema' => $schema,
                ]);

                if ($hasSchema) {
                    $action->callAfterFormFilled();
                }
            } catch (Halt|Cancel) {
                $this->unmountAction(cancelParentActions: false);

                return null;
            } catch (ValidationException $exception) {
                $this->unmountAction(cancelParentActions: false);

                throw $exception;
            }

            if (! $this->mountedActionShouldOpenModal($action)) {
                $result = $this->callMountedAction();

                // The action can have stopped itself without unmounting, by halting, and it has no
                // modal to stop in. If another action was mounted while it was running, it must remain
                // on the stack until that action closes.
                if ($this->getMountedAction() === $action) {
                    $this->unmountAction(cancelParentActions: false);
                }

                return $result;
            }

            $this->getActionsSchemaHostOrNull()?->clearSchemaValidation('mountedActionSchema' . array_key_last($this->mountedActions));

            $this->dispatchBrowserEvent('sy:open-modal', ['id' => $this->getMountedModalId()]);

            return null;
        } finally {
            $this->mountActionNestingLevel--;
        }
    }

    /**
     * Unmounts every action on top of the stack that has no modal to be seen in.
     */
    protected function unmountActionsWithoutModals(): void
    {
        while ($this->mountedActions !== []) {
            $action = $this->getMountedAction();

            if ($action !== null && $this->mountedActionShouldOpenModal($action)) {
                break;
            }

            array_pop($this->mountedActions);
        }
    }

    /**
     * @param array<string, mixed> $arguments
     */
    #[LiveAction]
    public function callMountedAction(#[LiveArg] array $arguments = []): mixed
    {
        $action = $this->getMountedAction();

        if ($action === null) {
            return null;
        }

        $mountedActions = $this->getMountedActions();

        $originalArguments = $action->getArguments();
        $action->mergeArguments($arguments);

        try {
            foreach (array_values($mountedActions) as $actionNestingIndex => $mountedAction) {
                $this->refuseForeignRecordKey($actionNestingIndex, $this->mountedActions[$actionNestingIndex], $mountedAction);
            }
        } catch (ActionNotResolvableException) {
            $action->arguments($originalArguments);
            $this->forgetMountedActions();

            return null;
        }

        // Security: availability is judged after the merge, on the arguments and the record the body would run on.
        foreach ($mountedActions as $mountedAction) {
            if (! $this->isMountedActionAvailable($mountedAction)) {
                $action->arguments($originalArguments);

                if ($mountedAction !== $action) {
                    $this->unmountAction(cancelParentActions: true);
                }

                return null;
            }
        }

        $rateLimit = $action->getRateLimit();

        if ($rateLimit !== null && $rateLimit !== 0) {
            $rateLimiter = $this->actionRateLimiter
                ?? throw new LogicException(sprintf('The action [%s] has a rate limit, which needs the container-built [%s], whose setActionRateLimiter() injects the rate limiter.', $action->getName(), static::class));

            try {
                $rateLimiter->hit($this, $action, $rateLimit, $this->getTableRowBoundRecordKey($action));
            } catch (RateLimitExceededException $exception) {
                $action->arguments($originalArguments);
                $action->sendRateLimitedNotification($exception);

                return null;
            }
        }

        $originallyMountedActions = $this->mountedActions;

        $result = null;
        $schema = null;
        $hasFinalizedDatabaseTransaction = false;

        try {
            $action->beginDatabaseTransaction();

            if ($this->mountedActionHasSchema($action)) {
                $action->callBeforeFormValidated();

                $schema = $this->getMountedActionSchema(mountedAction: $action);

                if ($schema instanceof Schema) {
                    $state = $schema->getState();

                    $action->callAfterFormValidated();
                    $action->data($state);
                    $action->callBefore();
                }
            } else {
                $action->callBefore();
            }

            $result = $action->call($schema instanceof Schema ? [
                'form' => $schema,
                'schema' => $schema,
            ] : []);
            $result = $action->callAfter() ?? $result;

            $this->afterActionCalled($action);

            if ($action->getStatus() === ActionStatus::Success) {
                $action->sendSuccessNotification();
                $action->dispatchSuccessRedirect();
            } else {
                $action->sendFailureNotification();
                $action->dispatchFailureRedirect();
            }
        } catch (Halt $exception) {
            $exception->shouldRollbackDatabaseTransaction()
                ? $action->rollBackDatabaseTransaction()
                : $action->commitDatabaseTransaction();

            return null;
        } catch (Cancel $exception) {
            $exception->shouldRollbackDatabaseTransaction()
                ? $action->rollBackDatabaseTransaction()
                : $action->commitDatabaseTransaction();

            $hasFinalizedDatabaseTransaction = true;

            // Falls through to unmount — Cancel closes the modal.
        } catch (ValidationException $exception) {
            $action->rollBackDatabaseTransaction();

            if (! $this->mountedActionShouldOpenModal($action)) {
                $action->arguments($originalArguments);
                $action->resetData();
                $this->unmountAction();
            }

            throw $exception;
        } catch (Throwable $exception) {
            $action->rollBackDatabaseTransaction();

            throw $exception;
        } finally {
            $this->getActionsTableHostOrNull()?->flushCachedTableRecords();
        }

        if (! $hasFinalizedDatabaseTransaction) {
            $action->commitDatabaseTransaction();
        }

        if (filled($redirectUrl = $action->getPendingRedirectUrl())) {
            $action->resetPendingRedirect();
            $this->unmountAction();

            return new RedirectResponse($redirectUrl);
        }

        $action->arguments($originalArguments);

        if (self::onlyActionNamesAndContexts($originallyMountedActions) !== self::onlyActionNamesAndContexts($this->mountedActions)) {
            $action->clearRecordAfter();

            return null;
        }

        $this->unmountAction();

        return $result;
    }

    protected function afterActionCalled(Action $action): void {}

    /**
     * The key of the row `resolveTableAction()` bound to the stack's root, for that root and each action its modals
     * nest under it, reached through the parents `prepareModalAction()` chained; `null` for any other action.
     */
    private function getTableRowBoundRecordKey(Action $action): ?string
    {
        $root = $action;

        while (($parentAction = $root->getParentAction()) instanceof Action) {
            $root = $parentAction;
        }

        // Security: only `resolveTableAction()` writes the pair, after it binds a row its table lists, and it writes it again whenever it resolves a record or column action as a stack's root, which must name its row, so the identity compare hands the limiter the table's key for the row the server last bound to this very root, never a key a frame wrote nor a row bound to another action.
        return ($root === $this->tableRowBoundAction) ? $this->tableRowBoundRecordKey : null;
    }

    /**
     * The identity a mounted stack is compared by while an action runs: an
     * action that replaced itself changed a name or a context, where one that
     * merely re-read its arguments did not.
     *
     * @param array<int, array{name: string, arguments: array<string, mixed>, context: array<string, mixed>}> $mountedActions
     *
     * @return array<int, array{name: string, context: array<string, mixed>}>
     */
    private static function onlyActionNamesAndContexts(array $mountedActions): array
    {
        return array_map(
            static fn(array $mountedAction): array => [
                'name' => $mountedAction['name'],
                'context' => $mountedAction['context'],
            ],
            $mountedActions,
        );
    }

    /**
     * @param array<string, mixed> $arguments
     * @param array<string, mixed> $context
     */
    public function replaceMountedAction(string $name, array $arguments = [], array $context = []): void
    {
        $this->forgetCachedMountedActionSchemas();

        $this->mountedActions = [];
        $this->cachedMountedActions = null;
        $this->mountedActionsData = [];

        $this->mountAction($name, $arguments, $context);
    }

    #[PostHydrate(priority: 10)]
    public function afterMountedActionsHydrated(): void
    {
        if ($this->mountedActions === []) {
            return;
        }

        $actions = $this->cacheMountedActions($this->mountedActions);

        // Security: every mounted action, even one that would only send an authorization notification, is asked again on every live request, so a stack its user may no longer use leaves nothing of itself live.
        if (($actions === []) || ! array_all($actions, $this->isMountedActionAvailable(...))) {
            $this->forgetMountedActions();
        }
    }

    /**
     * Drops the whole stack, its resolved cache, its data and every frame's schema, so a refused stack leaves nothing of
     * itself live.
     */
    private function forgetMountedActions(): void
    {
        $this->forgetCachedMountedActionSchemas();

        $this->mountedActions = [];
        $this->cachedMountedActions = [];
        $this->mountedActionsData = [];
    }

    #[LiveAction]
    public function unmountAction(#[LiveArg] bool|string|null $cancelParentActions = null): void
    {
        $id = $this->getMountedModalId();

        $action = $this->getMountedAction();

        if (($cancelParentActions === false) || ($action === null)) {
            array_pop($this->mountedActions);
        } elseif (
            ($cancelParentActions === true)
            || (($cancelParentActions === null) && $action->shouldCancelAllParentActions())
        ) {
            $this->mountedActions = [];
        } else {
            $parentActionToCancelTo = is_string($cancelParentActions)
                ? $cancelParentActions
                : $action->getParentActionToCancelTo();

            while (true) {
                $recentlyClosedParentAction = array_pop($this->mountedActions);

                if (
                    blank($parentActionToCancelTo)
                    || ($recentlyClosedParentAction === null)
                    || ($recentlyClosedParentAction['name'] === $parentActionToCancelTo)
                ) {
                    break;
                }
            }
        }

        if ($this->mountActionNestingLevel === 0) {
            // Closing a modal can expose an action that has no modal of its own, which
            // would then be stuck on the stack with nothing to show.
            $this->unmountActionsWithoutModals();
        }

        while (count($this->cachedMountedActions ?? []) > count($this->mountedActions)) {
            array_pop($this->cachedMountedActions);
        }

        foreach (array_keys($this->mountedActionsData) as $actionNestingIndex) {
            if ($actionNestingIndex < count($this->mountedActions)) {
                continue;
            }

            unset($this->mountedActionsData[$actionNestingIndex], $this->cachedMountedActionHasSchema[$actionNestingIndex]);

            $this->forgetMountedActionSchema($actionNestingIndex);
        }

        if ($this->mountedActions === []) {
            $action?->clearRecordAfter();
        }

        $this->dispatchBrowserEvent('sy:close-modal', ['id' => $id]);
    }

    public function getMountedAction(?int $actionNestingIndex = null): ?Action
    {
        if ($this->mountedActions === []) {
            return null;
        }

        // A stack over the limit never resolves, and resolving its top here would fail and forget the schemas, and their validation, of every frame beneath it.
        if (count($this->mountedActions) > $this->getMaxMountedActions()) {
            return null;
        }

        $actionNestingIndex ??= array_key_last($this->mountedActions);

        if ($this->resolvingMountedActions !== null) {
            return $this->resolvingMountedActions[$actionNestingIndex] ?? null;
        }

        if (array_key_exists((string) $actionNestingIndex, $this->cachedMountedActions ?? [])) {
            return $this->cachedMountedActions[$actionNestingIndex];
        }

        $cached = $this->cacheMountedActions(array_slice($this->mountedActions, 0, $actionNestingIndex + 1));

        return $cached[$actionNestingIndex] ?? null;
    }

    /**
     * @return array<Action>
     */
    public function getMountedActions(): array
    {
        if ($this->mountedActions === []) {
            return [];
        }

        if ($this->resolvingMountedActions !== null) {
            return $this->resolvingMountedActions;
        }

        $cachedMountedActions = $this->cachedMountedActions ?? [];

        if (array_key_exists(count($this->mountedActions) - 1, $cachedMountedActions)) {
            return $cachedMountedActions;
        }

        return $this->cacheMountedActions($this->mountedActions);
    }

    /**
     * @return array<string, mixed>
     */
    public function getMountedActionData(?int $actionNestingIndex = null): array
    {
        if ($this->mountedActions === []) {
            return [];
        }

        $actionNestingIndex ??= array_key_last($this->mountedActions);

        return $this->mountedActionsData[$actionNestingIndex] ?? [];
    }

    public function getMountedActionSchema(?int $actionNestingIndex = null, ?Action $mountedAction = null): ?Schema
    {
        if ($this->mountedActions === []) {
            return null;
        }

        $actionNestingIndex ??= $mountedAction?->getNestingIndex() ?? array_key_last($this->mountedActions);

        $mountedAction ??= $this->getMountedAction($actionNestingIndex);

        if (! $mountedAction instanceof Action) {
            return null;
        }

        $host = $this->getActionsSchemaHostOrNull();

        if ($host === null) {
            if ($mountedAction->getSchema(Schema::make()) instanceof Schema) {
                throw new LogicException("Action [{$mountedAction->getName()}] declares a schema but " . static::class . ' is not a schema host — implement ' . InteractsWithSchemas::class . ' and use the ' . HasSchemas::class . ' trait.');
            }

            return null;
        }

        $schemaName = "mountedActionSchema{$actionNestingIndex}";

        if ($host->hasCachedSchema($schemaName)) {
            return $host->getSchema($schemaName);
        }

        return $host->cacheSchema($schemaName, $mountedAction->getSchema(
            $host->makeSchema()
                ->record(fn(): object|array|string|null => $this->resolveMountedActionSchemaRecord($mountedAction))
                ->key($schemaName)
                ->statePath("mountedActionsData.{$actionNestingIndex}")
                ->operation($this->getMountedActionSchemaOperation($actionNestingIndex))
                ->rootHeadingLevel(3),
        ));
    }

    /**
     * Filament's model chain: the action's record, then its class — the host
     * default reached only when the action is not owned by a schema component —
     * then the owning component's record or class, then the host's own answer.
     * A record that is neither an object nor an array record is a bare key the
     * action holds, which nothing resolves, and binds nothing — a string here
     * means a class.
     *
     * @internal
     *
     * @return object|array<string, mixed>|string|null
     */
    protected function resolveMountedActionSchemaRecord(Action $action): object|array|string|null
    {
        $schemaComponent = $action->getSchemaComponent();
        $withDefault = !$schemaComponent instanceof Component;

        $record = $action->getRecord(withDefault: $withDefault);

        if (is_object($record)) {
            return $record;
        }

        if (is_array($record)) {
            return array_filter($record, is_string(...), ARRAY_FILTER_USE_KEY);
        }

        return $action->getRecordClass(withDefault: $withDefault)
            ?? $schemaComponent?->getRecord()
            ?? $schemaComponent?->getRecordClass()
            ?? $this->getMountedActionSchemaRecord();
    }

    /**
     * The dotted chain of mounted action names down to this frame — `edit`, or
     * `edit.attachFile` one modal deeper — which is what `visibleOn('edit')` reads.
     *
     * @internal
     */
    protected function getMountedActionSchemaOperation(int $actionNestingIndex): string
    {
        return implode('.', array_column(array_slice($this->mountedActions, 0, $actionNestingIndex + 1), 'name'));
    }

    public function mountedActionHasSchema(?Action $mountedAction = null): bool
    {
        if ($this->mountedActions === []) {
            return false;
        }

        $actionNestingIndex = $mountedAction?->getNestingIndex() ?? array_key_last($this->mountedActions);

        if (isset($this->cachedMountedActionHasSchema[$actionNestingIndex])) {
            return $this->cachedMountedActionHasSchema[$actionNestingIndex];
        }

        $hasSchema = count($this->getMountedActionSchema($actionNestingIndex, $mountedAction)?->getComponents() ?? []) > 0;

        // A stack still resolving answers no schema for a frame it has not reached.
        if ($this->resolvingMountedActions === null) {
            $this->cachedMountedActionHasSchema[$actionNestingIndex] = $hasSchema;
        }

        return $hasSchema;
    }

    /**
     * @internal
     */
    protected function forgetMountedActionSchema(int $actionNestingIndex): void
    {
        $host = $this->getActionsSchemaHostOrNull();

        if ($host === null) {
            return;
        }

        $host->cacheSchema("mountedActionSchema{$actionNestingIndex}", null);
        $host->clearSchemaValidation("mountedActionSchema{$actionNestingIndex}");
    }

    /**
     * Forgets the schema of every mounted frame from the index on, so a field of a refused stack is reached by no
     * state hook, exposed method or upload.
     */
    protected function forgetCachedMountedActionSchemas(int $fromNestingIndex = 0): void
    {
        $actionNestingIndexes = array_unique([
            ...array_keys($this->mountedActions),
            ...array_keys($this->cachedMountedActionHasSchema),
        ]);

        foreach ($actionNestingIndexes as $actionNestingIndex) {
            if ($actionNestingIndex < $fromNestingIndex) {
                continue;
            }

            $this->forgetMountedActionSchema($actionNestingIndex);

            unset($this->cachedMountedActionHasSchema[$actionNestingIndex]);
        }
    }

    /**
     * @return array<int, array{name: string, arguments: array<string, mixed>, context: array<string, mixed>}>
     */
    public function dehydrateMountedActions(): array
    {
        return $this->mountedActions;
    }

    /**
     * @param array<int, array{name: string, arguments: array<string, mixed>, context: array<string, mixed>}> $mountedActions
     * @return array<Action>
     */
    protected function cacheMountedActions(array $mountedActions): array
    {
        $this->resolvingMountedActions = [];

        try {
            return $this->cachedMountedActions = $this->resolveActions($mountedActions);
        } catch (ActionNotResolvableException) {
            $this->forgetCachedMountedActionSchemas();

            return $this->cachedMountedActions = [];
        } finally {
            $this->resolvingMountedActions = null;
        }
    }

    /**
     * Whether a mounted action may still be used: it is enabled, authorized and not only a link.
     */
    protected function isMountedActionAvailable(Action $action): bool
    {
        return ! $action->isDisabled()
            && $action->isAuthorized()
            && (!filled($action->getUrl()) || $action->isLiveComponentClickHandlerEnabled());
    }

    protected function getMaxMountedActions(): int
    {
        return 20;
    }

    /**
     * @param array<int, array{name: string, arguments: array<string, mixed>, context: array<string, mixed>}> $actions
     * @return array<Action>
     */
    protected function resolveActions(array $actions): array
    {
        // Security: a client grows the stack by one frame per mountAction() call, and a schema component's action resolves under any parent, so a stack of any depth would otherwise be resolved on every later request, at a cost that grows with its depth.
        if (count($actions) > $this->getMaxMountedActions()) {
            throw new ActionNotResolvableException('Too many actions are mounted.');
        }

        $resolvedActions = [];

        $this->tableRowBoundAction = null;
        $this->tableRowBoundRecordKey = null;

        foreach ($actions as $actionNestingIndex => $descriptor) {
            $parentAction = array_last($resolvedActions);

            if (($parentAction instanceof Action) && ($parentAction->isDisabled() || ! $parentAction->isAuthorized())) {
                throw new ActionNotResolvableException('The parent action is not available.');
            }

            if (mb_trim($descriptor['name']) === '') {
                throw new ActionNotResolvableException('An action tried to resolve without a name.');
            }

            if (filled($descriptor['context']['schemaComponent'] ?? null)) {
                $resolvedAction = $this->resolveSchemaComponentAction($descriptor, $resolvedActions);
            } elseif ($this->isTableActionDescriptor($descriptor)) {
                $resolvedAction = $this->resolveTableAction($descriptor, $resolvedActions);
            } else {
                $resolvedAction = $this->resolveAction($descriptor, $resolvedActions);
            }

            if ($resolvedAction === null) {
                break;
            }

            if ($descriptor['arguments'] !== []) {
                $resolvedAction->mergeArguments($descriptor['arguments']);
            }

            $this->refuseForeignRecordKey($actionNestingIndex, $descriptor, $resolvedAction);

            $resolvedAction->nestingIndex($actionNestingIndex);

            $resolvedActions[] = $resolvedAction;

            if ($this->resolvingMountedActions !== null) {
                $this->resolvingMountedActions = $resolvedActions;
            }

            $this->getActionsSchemaHostOrNull()?->cacheSchema(
                "mountedActionSchema{$actionNestingIndex}",
                $this->getMountedActionSchema($actionNestingIndex, $resolvedAction),
            );
        }

        return $resolvedActions;
    }

    public function mountedActionShouldOpenModal(?Action $mountedAction = null): bool
    {
        return ($mountedAction ?? $this->getMountedAction())?->shouldOpenModal(
            checkForSchemaUsing: $this->mountedActionHasSchema(...),
        ) ?? false;
    }

    public function getAction(string $name): ?Action
    {
        if (array_key_exists($name, $this->cachedActions)) {
            return $this->cachedActions[$name];
        }

        if ((! str_ends_with($name, 'Action')) && method_exists($this, $method = "{$name}Action")) {
            $methodName = $method;
        } elseif (method_exists($this, $name)) {
            $methodName = $name;
        } else {
            return null;
        }

        // Security: a client names the method through mountAction()'s $name, so refuse before invoking any method of the host's contract (the host's own machinery, whose getMountedAction() answers a mounted action under a name that is not its own), any that needs an argument or any that does not declare an action.
        if (method_exists(InteractsWithActions::class, $methodName)) {
            return null;
        }

        $methodReflection = new ReflectionMethod($this, $methodName);

        if ($methodReflection->getNumberOfRequiredParameters() > 0) {
            return null;
        }

        $returnTypeReflection = $methodReflection->getReturnType();

        if (!$returnTypeReflection instanceof ReflectionType) {
            return null;
        }

        $returnTypes = $returnTypeReflection instanceof ReflectionUnionType
            ? $returnTypeReflection->getTypes()
            : [$returnTypeReflection];

        $hasActionReturnType = array_any(
            $returnTypes,
            fn(ReflectionType $returnType): bool => $returnType instanceof ReflectionNamedType
                && is_a($returnType->getName(), Action::class, allow_string: true),
        );

        if (! $hasActionReturnType) {
            return null;
        }

        $action = $this->{$methodName}();

        if (! $action instanceof Action) {
            throw new ActionNotResolvableException('Actions must be an instance of ' . Action::class . ". The [{$methodName}] method on the live component returned an instance of [" . get_debug_type($action) . '].');
        }

        if ($action->getName() !== $name) {
            $action->liveComponent($this);

            return $action;
        }

        return $this->cacheAction($action);
    }

    public function getDefaultActionUrl(Action $action): ?string
    {
        return null;
    }

    public function getDefaultActionSuccessRedirectUrl(Action $action): ?string
    {
        return null;
    }

    public function getDefaultActionFailureRedirectUrl(Action $action): ?string
    {
        return null;
    }

    public function getDefaultActionSchemaResolver(Action $action): ?Closure
    {
        return null;
    }

    /**
     * @return object|array<string, mixed>|null
     */
    public function getDefaultActionRecord(Action $action): object|array|null
    {
        return null;
    }

    public function getDefaultActionRecordTitle(Action $action): string|TranslatableInterface|null
    {
        return null;
    }

    /**
     * @return class-string|null
     */
    public function getDefaultActionRecordClass(Action $action): ?string
    {
        return null;
    }

    public function getDefaultActionRecordLabel(Action $action): string|TranslatableInterface|null
    {
        return null;
    }

    public function getDefaultActionRelationship(Action $action): ?Relationship
    {
        return null;
    }

    public function getDefaultActionAuthorizationResponse(Action $action): ?AccessDecision
    {
        return null;
    }

    public function getDefaultActionIndividualRecordAuthorizationResponseResolver(Action $action): ?Closure
    {
        return null;
    }

    /**
     * The record or class the mounted action's schema binds when the action's
     * own chain answers nothing — a list page answers its resource's class, a
     * record page its record.
     *
     * @return object|array<string, mixed>|string|null
     */
    protected function getMountedActionSchemaRecord(): object|array|string|null
    {
        return null;
    }

    public function cacheAction(Action $action): Action
    {
        $action->liveComponent($this);

        return $this->cachedActions[$action->getName()] = $action;
    }

    /**
     * @internal
     */
    public function markActionModalsRendered(): void
    {
        $this->hasRenderedActionModals = true;
    }

    /**
     * @internal
     */
    public function hasRenderedActionModals(): bool
    {
        return $this->hasRenderedActionModals;
    }

    public function getActionsHostId(): string
    {
        return $this->actionsHostId ??= bin2hex(random_bytes(4));
    }

    public function getMountedModalId(?int $actionNestingIndex = null): string
    {
        $actionNestingIndex ??= ($this->mountedActions === []) ? 0 : array_key_last($this->mountedActions);

        return "sy-{$this->getActionsHostId()}-action-{$actionNestingIndex}";
    }

    public function isMountedActionModalOpen(int $actionNestingIndex): bool
    {
        if ($this->mountedActions === []) {
            return false;
        }

        if ($actionNestingIndex === array_key_last($this->mountedActions)) {
            return $this->mountedActionShouldOpenModal();
        }

        foreach ($this->getMountedActions() as $mountedAction) {
            if (($mountedAction->getNestingIndex() ?? 0) <= $actionNestingIndex) {
                continue;
            }

            if (! $this->mountedActionShouldOpenModal($mountedAction)) {
                continue;
            }

            if (! $mountedAction->shouldOverlayParentActions()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array{name: string, arguments: array<string, mixed>, context: array<string, mixed>} $descriptor
     * @param array<Action> $parentActions
     */
    protected function resolveAction(array $descriptor, array $parentActions): ?Action
    {
        if ($parentActions !== []) {
            $parentAction = array_last($parentActions);

            return $parentAction->getModalAction($descriptor['name'])
                ?? throw new ActionNotResolvableException("Action [{$descriptor['name']}] was not found for action [{$parentAction->getName()}].");
        }

        $resolvedAction = $this->getAction($descriptor['name']);

        // Security: an action is mounted only under its own name, so a method that answers an action named otherwise cannot be mounted by the name of the method.
        if ($resolvedAction === null || $resolvedAction->getName() !== $descriptor['name']) {
            return null;
        }

        return $resolvedAction;
    }

    /**
     * Refuses the record key a client sent for a schema component's frame, at any depth, or for the stack's root frame
     * when `resolveAction()` resolves it: a key that is no string or int, or that differs from the key the action mints,
     * a key sent where it mints none included. A frame that sends no key passes, a table's frame is its own resolver's,
     * a parent's modal action above the root is not compared, and neither is a schema component's action whose own
     * `record()` names another record than its schema's.
     *
     * @param array{name: string, arguments: array<string, mixed>, context: array<string, mixed>} $descriptor
     *
     * @throws ActionNotResolvableException
     */
    private function refuseForeignRecordKey(int $actionNestingIndex, array $descriptor, Action $action): void
    {
        $recordKey = $descriptor['context']['recordKey'] ?? null;
        // The order resolveActions() asks in: a frame naming a schema component is resolved as one, whatever else it carries.
        $isSchemaComponentFrame = filled($descriptor['context']['schemaComponent'] ?? null);

        if ($recordKey === null || (! $isSchemaComponentFrame && ($actionNestingIndex > 0 || $this->isTableActionDescriptor($descriptor)))) {
            return;
        }

        if ($isSchemaComponentFrame && $this->namesAnotherRecordThanItsSchema($action)) {
            return;
        }

        // Security: the key carries no checksum, so it binds no record and is only compared with the one the action mints from the record its component, its host or its arguments gave it, which refuses a frame whose component now holds another record.
        if (! is_string($recordKey) && ! is_int($recordKey)) {
            throw new ActionNotResolvableException('The record key must be a string or an integer.');
        }

        $mintedRecordKey = $action->getContext()['recordKey'] ?? '';

        if (! is_string($mintedRecordKey) || ((string) $recordKey !== $mintedRecordKey)) {
            throw new ActionNotResolvableException(sprintf('Action [%s] does not belong to the record its key names.', $descriptor['name']));
        }
    }

    /**
     * Whether a `record()` of the action's own, or of a group holding it, names another record than its schema's, so
     * the action is not tied to what its component holds.
     */
    private function namesAnotherRecordThanItsSchema(Action $action): bool
    {
        $owner = $action;

        while ($owner !== null && ! $owner->hasRecord()) {
            $owner = $owner->getGroup();
        }

        if ($owner === null) {
            return false;
        }

        $record = $action->getRecord(withDefault: false);
        $schemaRecord = $action->getSchemaContainer()?->getRecord() ?? $action->getSchemaComponent()?->getRecord();

        if (! $record || $record === $schemaRecord) {
            return false;
        }

        // Security: a component's record() closure is read again on every call and may answer a new object each time, which a `record()` answering null falls back to, so objects are told apart by class and key, never by identity alone.
        return ! is_object($record) || ! is_object($schemaRecord)
            || $record::class !== $schemaRecord::class
            || $action->resolveRecordKey($record) !== $action->resolveRecordKey($schemaRecord);
    }

    /**
     * @param array{name: string, arguments: array<string, mixed>, context: array<string, mixed>} $descriptor
     */
    private function isTableActionDescriptor(array $descriptor): bool
    {
        return $this->getActionsTableHostOrNull() !== null && filled($descriptor['context']['table'] ?? null);
    }

    /**
     * @param array{name: string, arguments: array<string, mixed>, context: array<string, mixed>} $descriptor
     * @param array<Action> $parentActions
     */
    protected function resolveTableAction(array $descriptor, array $parentActions): ?Action
    {
        $host = $this->getActionsTableHost();

        if ($parentActions !== []) {
            $parentAction = array_last($parentActions);

            return $parentAction->getModalAction($descriptor['name'])
                ?? throw new ActionNotResolvableException("Action [{$descriptor['name']}] was not found for action [{$parentAction->getName()}].");
        }

        $resolvedAction = null;

        if ($descriptor['context']['bulk'] ?? false) {
            $resolvedAction = $host->getTable()->getBulkAction($descriptor['name']);
        }

        $resolvedAction ??= $host->getTable()->getAction($descriptor['name'])
            ?? throw new ActionNotResolvableException("Action [{$descriptor['name']}] not found on table.");

        $recordKey = $descriptor['context']['recordKey'] ?? null;
        $column = array_find(array_reverse($host->getTable()->getColumns()), static fn(Column $column): bool => $column->getAction() === $resolvedAction);
        $isRecordAction = ($column instanceof Column) || in_array($resolvedAction, $host->getTable()->getFlatRecordActions(), true);

        if (filled($recordKey)) {
            if (! is_string($recordKey) && ! is_int($recordKey)) {
                throw new ActionNotResolvableException('The record key must be a string or an integer.');
            }

            // Security: only a record or column action takes a record from the client, so a header, toolbar or bulk action keeps its record class as the voters' subject.
            if (! $isRecordAction) {
                throw new ActionNotResolvableException(sprintf('Action [%s] is not registered as a table record action.', $descriptor['name']));
            }

            $record = $host->getTableRecord((string) $recordKey);

            if ($record === null) {
                throw new ActionNotResolvableException(sprintf('Record [%s] no longer exists.', (string) $recordKey));
            }

            $resolvedAction->getRootGroup()?->record($record) ?? $resolvedAction->record($record);

            // Security: a column hidden from a user hides its action from that user too, at every resolution, so a stack mounted through it is refused once the column is hidden.
            if (($column instanceof Column) && $column->record($record)->isHidden()) {
                throw new ActionNotResolvableException(sprintf('Action [%s] belongs to a hidden table column.', $descriptor['name']));
            }

            $this->tableRowBoundAction = $resolvedAction;
            $this->tableRowBoundRecordKey = $host->getTable()->getRecordKey($record);
        }

        if (! filled($recordKey) && $isRecordAction) {
            throw new ActionNotResolvableException(sprintf('Action [%s] is a record action of the table; name its record.', $descriptor['name']));
        }

        return $resolvedAction;
    }

    /**
     * @param array{name: string, arguments: array<string, mixed>, context: array<string, mixed>} $descriptor
     * @param array<Action> $parentActions
     */
    protected function resolveSchemaComponentAction(array $descriptor, array $parentActions): ?Action
    {
        $host = $this->getActionsSchemaHostOrNull() ?? throw new LogicException('An action context supplied a schemaComponent key but ' . static::class . ' is not a schema host — implement ' . InteractsWithSchemas::class . ' and use the ' . HasSchemas::class . ' trait.');

        $key = $descriptor['context']['schemaComponent'] ?? null;

        if (! is_string($key)) {
            return null;
        }

        $dotPosition = mb_strpos($key, '.');
        $schemaName = ($dotPosition === false) ? $key : mb_substr($key, 0, $dotPosition);
        $nestedContainerKey = ($dotPosition === false) ? null : mb_substr($key, $dotPosition + 1);

        if (($parentActions !== []) && (! $host->hasCachedSchema($schemaName))) {
            return null;
        }

        $schema = $host->resolveSchemaByName($schemaName);

        if (!$schema instanceof Schema) {
            return null;
        }

        $action = $schema->getAction($descriptor['name'], $nestedContainerKey);

        return $action?->liveComponent($this);
    }

    private function getActionsSchemaHostOrNull(): ?InteractsWithSchemas
    {
        return $this instanceof InteractsWithSchemas ? $this : null;
    }

    private function getActionsTableHost(): InteractsWithTable
    {
        if (! $this instanceof InteractsWithTable) {
            throw new LogicException('An action context supplied a table flag but ' . static::class . ' is not a table host — implement ' . InteractsWithTable::class . '.');
        }

        return $this;
    }

    private function getActionsTableHostOrNull(): ?InteractsWithTable
    {
        return $this instanceof InteractsWithTable ? $this : null;
    }
}

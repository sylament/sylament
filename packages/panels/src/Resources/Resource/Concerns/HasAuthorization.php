<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Resource\Concerns;

use BackedEnum;
use LogicException;
use ReflectionMethod;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\Resource;
use Sylament\Support\Authorization\AccessDecisions;
use Sylament\Support\Authorization\AllowedByDefault;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Service\Attribute\Required;
use UnitEnum;

trait HasAuthorization
{
    // Security: a resource asks the application's voters each ability Filament's policies answer, on the record, else
    // on its record class. An ability no voter has an opinion on is allowed, as Filament allows one with no policy,
    // unless the resource calls `checkPolicyExistence(false)` or its panel `strictAuthorization()`.

    protected static bool $shouldCheckPolicyExistence = true;

    protected static bool $shouldSkipAuthorization = false;

    /**
     * @var array<string, array{0: ?object, 1: AccessDecision}>
     */
    protected array $authorizationMethodOverridesInProgress = [];

    private ?AuthorizationCheckerInterface $authorizationChecker = null;

    /**
     * @internal the application's checker, `null` in a kernel without SecurityBundle
     */
    #[Required]
    public function setAuthorizationChecker(?AuthorizationCheckerInterface $authorizationChecker = null): void
    {
        $this->authorizationChecker = $authorizationChecker;
    }

    public function canAccess(): bool
    {
        return $this->canViewAny();
    }

    /**
     * @throws LogicException when no voter answers under the panel's `strictAuthorization()`, or a kernel without
     *                        SecurityBundle cannot answer `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public function getAuthorizationResponse(string|UnitEnum $action, ?object $record = null): AccessDecision
    {
        return $this->getSubjectAuthorizationResponse($action, $record ?? $this->getRecordClass());
    }

    /**
     * Asks an ability on any subject, a record class or a record of another class included, under this resource's
     * switches and default.
     *
     * @internal
     *
     * @param object|class-string $subject
     *
     * @throws LogicException when no voter answers under the panel's `strictAuthorization()`, or a kernel without
     *                        SecurityBundle cannot answer `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public function getSubjectAuthorizationResponse(string|UnitEnum $action, object|string $subject): AccessDecision
    {
        if (static::shouldSkipAuthorization()) {
            return AccessDecisions::make(isGranted: true);
        }

        return self::answerAuthorization(
            authorizationChecker: $this->authorizationChecker,
            currentPanel: $this->getCurrentPanel(),
            panels: $this->getPanels(),
            shouldCheckPolicyExistence: static::shouldCheckPolicyExistence(),
            asker: static::class,
            ability: static::getAuthorizationAbility($action),
            subject: $subject,
        );
    }

    public function can(string|UnitEnum $action, ?object $record = null): bool
    {
        return $this->getAuthorizationResponse($action, $record)->isGranted;
    }

    /**
     * @throws AccessDeniedHttpException when the answer is a denial
     */
    public function authorize(string|UnitEnum $action, ?object $record = null): AccessDecision
    {
        $response = $this->getAuthorizationResponse($action, $record);

        $this->authorizeAuthorizationResponse($response, static::getAuthorizationAbility($action), $record ?? $this->getRecordClass());

        return $response;
    }

    public static function checkPolicyExistence(bool $condition = true): void
    {
        static::assertDeclaresStatic('shouldCheckPolicyExistence', __FUNCTION__);

        static::$shouldCheckPolicyExistence = $condition;
    }

    public static function skipAuthorization(bool $condition = true): void
    {
        // Security: skipping authorization allows every ability of this resource to every user of its panel.

        static::assertDeclaresStatic('shouldSkipAuthorization', __FUNCTION__);

        static::$shouldSkipAuthorization = $condition;
    }

    public static function shouldCheckPolicyExistence(): bool
    {
        return static::$shouldCheckPolicyExistence;
    }

    public static function shouldSkipAuthorization(): bool
    {
        return static::$shouldSkipAuthorization;
    }

    public function getViewAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponse('viewAny');
    }

    public function getCreateAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canCreate', 'create');
    }

    public function getEditAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canEdit', 'update', $record);
    }

    public function getDeleteAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponse('delete', $record);
    }

    public function getDeleteAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponse('deleteAny');
    }

    public function getForceDeleteAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponse('forceDelete', $record);
    }

    public function getForceDeleteAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponse('forceDeleteAny');
    }

    public function getReorderAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponse('reorder');
    }

    public function getReplicateAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponse('replicate', $record);
    }

    public function getRestoreAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponse('restore', $record);
    }

    public function getRestoreAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponse('restoreAny');
    }

    public function getViewAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canView', 'view', $record);
    }

    public function canViewAny(): bool
    {
        return $this->getViewAnyAuthorizationResponse()->isGranted;
    }

    public function canCreate(): bool
    {
        return $this->getCreateAuthorizationResponse()->isGranted;
    }

    public function canEdit(object $record): bool
    {
        return $this->getEditAuthorizationResponse($record)->isGranted;
    }

    public function canDelete(object $record): bool
    {
        return $this->getDeleteAuthorizationResponse($record)->isGranted;
    }

    public function canDeleteAny(): bool
    {
        return $this->getDeleteAnyAuthorizationResponse()->isGranted;
    }

    public function canForceDelete(object $record): bool
    {
        return $this->getForceDeleteAuthorizationResponse($record)->isGranted;
    }

    public function canForceDeleteAny(): bool
    {
        return $this->getForceDeleteAnyAuthorizationResponse()->isGranted;
    }

    public function canReorder(): bool
    {
        return $this->getReorderAuthorizationResponse()->isGranted;
    }

    public function canReplicate(object $record): bool
    {
        return $this->getReplicateAuthorizationResponse($record)->isGranted;
    }

    public function canRestore(object $record): bool
    {
        return $this->getRestoreAuthorizationResponse($record)->isGranted;
    }

    public function canRestoreAny(): bool
    {
        return $this->getRestoreAnyAuthorizationResponse()->isGranted;
    }

    public function canView(object $record): bool
    {
        return $this->getViewAuthorizationResponse($record)->isGranted;
    }

    /**
     * @throws AccessDeniedHttpException when the answer is a denial
     */
    public function authorizeViewAny(): void
    {
        $this->authorizeAuthorizationResponse($this->getViewAnyAuthorizationResponse(), 'viewAny', $this->getRecordClass());
    }

    /**
     * @throws AccessDeniedHttpException when the answer is a denial
     */
    public function authorizeCreate(): void
    {
        $this->authorizeAuthorizationResponse($this->getCreateAuthorizationResponse(), 'create', $this->getRecordClass());
    }

    /**
     * @throws AccessDeniedHttpException when the answer is a denial
     */
    public function authorizeEdit(object $record): void
    {
        $this->authorizeAuthorizationResponse($this->getEditAuthorizationResponse($record), 'update', $record);
    }

    /**
     * @throws AccessDeniedHttpException when the answer is a denial
     */
    public function authorizeView(object $record): void
    {
        $this->authorizeAuthorizationResponse($this->getViewAuthorizationResponse($record), 'view', $record);
    }

    /**
     * The record ladder of a record others hang under: `view` or `update` granted by a voter passes, else either denied
     * fails, by a voter or by the resource's `canView()` or `canEdit()` override, else the resource's default answers
     * both, strict throwing only then. Under `skipAuthorization()` no voter is asked and both rungs start granted, so only
     * overrides refusing both fail it.
     *
     * @internal
     *
     * @throws LogicException when neither rung is answered under the panel's `strictAuthorization()`
     */
    public function getRecordAccessResponse(object $record): AccessDecision
    {
        $skipped = static::shouldSkipAuthorization() ? AccessDecisions::make(isGranted: true) : null;

        $view = $this->applyAuthorizationMethodOverride('canView', $skipped ?? $this->askAuthorizationVoters('view', $record), $record);

        if ($view->isGranted && (! $view instanceof AllowedByDefault)) {
            return $view;
        }

        $update = $this->applyAuthorizationMethodOverride('canEdit', $skipped ?? $this->askAuthorizationVoters('update', $record), $record);

        if ($update->isGranted && (! $update instanceof AllowedByDefault)) {
            return $update;
        }

        return match (true) {
            ! $view instanceof AllowedByDefault => $view,
            ! $update instanceof AllowedByDefault => $update,
            default => self::answerAuthorizationDefault($view, $this->getCurrentPanel(), $this->getPanels(), static::shouldCheckPolicyExistence(), static::class, ['view', 'update'], $record),
        };
    }

    /**
     * Asks each ancestor of a nested page, nearest first, its resource's `canAccess()` and then the ladder on its record.
     *
     * @internal
     *
     * @param list<array{parameter: string, resource: Resource, record: object}> $chain the ancestors root-first, as the page resolves them
     *
     * @throws AccessDeniedHttpException at the first ancestor that refuses
     */
    public function authorizeRecordChain(array $chain): void
    {
        foreach (array_reverse($chain) as ['resource' => $resource, 'record' => $record]) {
            if (! $resource->canAccess()) {
                throw AccessDecisions::denial(subject: $resource->getRecordClass());
            }

            $response = $resource->getRecordAccessResponse($record);

            if (! $response->isGranted) {
                throw AccessDecisions::denial($response, subject: $record);
            }
        }
    }

    /**
     * Keeps an application's `canCreate()`, `canEdit()` or `canView()` override answering on the response methods'
     * path: it may deny what the voters allow, never allow what they deny.
     *
     * @internal
     */
    protected function getAuthorizationResponseUsingMethodOverride(string $method, string $action, ?object $record = null): AccessDecision
    {
        $key = static::class . '::' . $method;

        // The override may call the parent `can*()` method, which calls this method again. Reuse the response computed
        // for the same record.
        if (array_key_exists($key, $this->authorizationMethodOverridesInProgress)) {
            [$inProgressRecord, $inProgressResponse] = $this->authorizationMethodOverridesInProgress[$key];

            return ($inProgressRecord === $record) ? $inProgressResponse : $this->getAuthorizationResponse($action, $record);
        }

        return $this->applyAuthorizationMethodOverride($method, $this->getAuthorizationResponse($action, $record), $record);
    }

    /**
     * The voters' answer on any subject, else what an ability no voter answered is worth to the class asking it; the
     * relationship table answers its own questions through it too.
     *
     * @internal
     *
     * @param class-string $asker the class whose `checkPolicyExistence()` applies
     * @param object|class-string $subject
     *
     * @throws LogicException when no voter answers under the panel's `strictAuthorization()`, or a kernel without
     *                        SecurityBundle cannot answer `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public static function answerAuthorization(?AuthorizationCheckerInterface $authorizationChecker, CurrentPanel $currentPanel, PanelRegistry $panels, bool $shouldCheckPolicyExistence, string $asker, string $ability, object|string $subject): AccessDecision
    {
        // Security: the panel services are required, so a caller built with `new`, which holds no checker either, throws
        // reading them rather than reaching the allowance a kernel without SecurityBundle answers.
        $response = self::inspectAuthorizationVoters($authorizationChecker, $ability, $subject);

        return ($response instanceof AllowedByDefault)
            ? self::answerAuthorizationDefault($response, $currentPanel, $panels, $shouldCheckPolicyExistence, $asker, [$ability], $subject)
            : $response;
    }

    /**
     * An ability as the voters are asked it: an enum reduced to its value or its name.
     *
     * @internal
     */
    public static function getAuthorizationAbility(string|UnitEnum $action): string
    {
        return match (true) {
            $action instanceof BackedEnum => (string) $action->value,
            $action instanceof UnitEnum => $action->name,
            default => $action,
        };
    }

    /**
     * The voters' answer on any subject, or a default allowance holding Symfony's decision when no voter had an opinion,
     * or holding none when no checker is wired.
     *
     * @param object|class-string $subject
     */
    private static function inspectAuthorizationVoters(?AuthorizationCheckerInterface $authorizationChecker, string $ability, object|string $subject): AccessDecision
    {
        if (! $authorizationChecker instanceof AuthorizationCheckerInterface) {
            return new AllowedByDefault();
        }

        $decision = AccessDecisions::ask($authorizationChecker, $ability, $subject);

        return AccessDecisions::abstained($decision) ? new AllowedByDefault($decision) : $decision;
    }

    /**
     * What an ability no voter answered is worth to the class asking it: a throw under the current, else the default,
     * panel's `strictAuthorization()`, Symfony's decision under its `checkPolicyExistence(false)`, else the default
     * allowance.
     *
     * @param class-string $asker the class whose `checkPolicyExistence()` applies
     * @param non-empty-list<string> $abilities the abilities no voter answered
     * @param object|class-string $subject
     *
     * @throws LogicException under the panel's `strictAuthorization()`, and under `checkPolicyExistence(false)` without a checker
     */
    private static function answerAuthorizationDefault(AllowedByDefault $abstention, CurrentPanel $currentPanel, PanelRegistry $panels, bool $shouldCheckPolicyExistence, string $asker, array $abilities, object|string $subject): AccessDecision
    {
        $panel = $currentPanel->get() ?? $panels->getDefault();
        $named = sprintf('the %s [%s] on [%s]', count($abilities) === 1 ? 'ability' : 'abilities', implode('] or [', $abilities), is_object($subject) ? $subject::class : $subject);

        if ($panel->isAuthorizationStrict()) {
            throw new LogicException(($abstention->decision instanceof AccessDecision)
                ? sprintf('Strict authorization mode is enabled, but no voter answered %s: write a voter that votes on it, or skip the authorization of [%s].', $named, $asker)
                : sprintf('Panel "%s" calls strictAuthorization(), which needs a voter to answer %s: install symfony/security-bundle and register its SecurityBundle, or leave strictAuthorization() off.', $panel->getId(), $named));
        }

        if (! $shouldCheckPolicyExistence) {
            return $abstention->decision ?? throw new LogicException(sprintf(
                '[%s] calls checkPolicyExistence(false), which needs a voter to answer %s: install symfony/security-bundle and register its SecurityBundle, or leave the policy existence check on.',
                $asker,
                $named,
            ));
        }

        return $abstention;
    }

    /**
     * Lets an overridden `can*()` method deny a granted response, the parent `can*()` it calls answering that response.
     */
    private function applyAuthorizationMethodOverride(string $method, AccessDecision $response, ?object $record): AccessDecision
    {
        if (! $response->isGranted) {
            return $response;
        }

        if (new ReflectionMethod($this, $method)->getDeclaringClass()->getName() === self::class) {
            return $response;
        }

        $key = static::class . '::' . $method;
        $this->authorizationMethodOverridesInProgress[$key] = [$record, $response];

        try {
            return ($this->{$method}(...array_filter([$record])) === true) ? $response : AccessDecisions::make(isGranted: false);
        } finally {
            unset($this->authorizationMethodOverridesInProgress[$key]);
        }
    }

    /**
     * @param object|class-string $subject
     */
    private function askAuthorizationVoters(string $ability, object|string $subject): AccessDecision
    {
        // Security: a resource built with `new` holds no checker either, which would read as a kernel without
        // SecurityBundle and allow, so it throws first, as every read of its services does.
        $this->getCurrentPanel();

        return self::inspectAuthorizationVoters($this->authorizationChecker, $ability, $subject);
    }

    /**
     * @throws AccessDeniedHttpException when the answer is a denial
     */
    private function authorizeAuthorizationResponse(AccessDecision $response, string $ability, object|string $subject): void
    {
        if (! $response->isGranted) {
            throw AccessDecisions::denial($response, $ability, $subject);
        }
    }
}

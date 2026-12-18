<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use BackedEnum;
use Closure;
use LogicException;
use Sylament\Support\Authorization\AccessDecisions;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Support\Twig\Template;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;
use UnitEnum;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

trait CanBeAuthorized
{
    // Security: an action has no automatic authorization and is allowed for every user; restrict one with
    // `authorize()`, `visible()` or `hidden()`.

    /**
     * @internal the answer `authorize()` stores: `null`, a bool, a closure or a decision as given, else the abilities to ask
     *
     * @var bool|Closure|AccessDecision|array{type: 'all'|'any', abilities: list<mixed>, arguments: object|string|array<mixed>|null}|null
     */
    protected bool|Closure|AccessDecision|array|null $authorization = null;

    protected string|TranslatableInterface|Closure|null $authorizationMessage = null;

    protected bool|Closure $hasAuthorizationTooltip = false;

    protected bool|Closure $hasAuthorizationNotification = false;

    protected bool|string|UnitEnum|Closure|null $authorizeIndividualRecords = null;

    /**
     * @internal the service `setAuthorizationChecker()` injects
     */
    protected ?AuthorizationCheckerInterface $authorizationChecker = null;

    /**
     * @internal the application's checker, `null` in a kernel without SecurityBundle
     */
    #[Required]
    public function setAuthorizationChecker(?AuthorizationCheckerInterface $authorizationChecker = null): void
    {
        $this->authorizationChecker = $authorizationChecker;
    }

    /**
     * @param object|class-string|array<mixed>|null $arguments the voters' subject in place of the record
     */
    public function authorize(mixed $abilities, object|string|array|null $arguments = null): static
    {
        if (is_bool($abilities) || ($abilities === null) || ($abilities instanceof Closure) || ($abilities instanceof AccessDecision)) {
            $this->authorization = $abilities;

            return $this;
        }

        if (! is_string($abilities) && ! is_array($abilities) && ! is_object($abilities)) {
            throw new LogicException(sprintf('The action [%s] cannot authorize a [%s]: pass a bool, a closure, a decision, an ability or a list of abilities.', $this->getName(), get_debug_type($abilities)));
        }

        $this->authorization = [
            'type' => 'all',
            'abilities' => $this->normalizeAuthorizationAbilities($abilities),
            'arguments' => $arguments,
        ];

        return $this;
    }

    /**
     * @param string|UnitEnum|array<string|UnitEnum> $abilities
     * @param object|class-string|array<mixed>|null $arguments the voters' subject in place of the record
     */
    public function authorizeAny(string|UnitEnum|array $abilities, object|string|array|null $arguments = null): static
    {
        $this->authorization = [
            'type' => 'any',
            'abilities' => $this->normalizeAuthorizationAbilities($abilities),
            'arguments' => $arguments,
        ];

        return $this;
    }

    public function isAuthorized(): bool
    {
        return $this->getAuthorizationResponse()->isGranted;
    }

    public function getAuthorizationResponse(): AccessDecision
    {
        if ($this->authorization === null) {
            $response = $this->getLiveComponentOrNull()?->getDefaultActionAuthorizationResponse($this);

            return ($response === null) ? AccessDecisions::make(isGranted: true) : AccessDecisions::narrow($response, owner: "the action [{$this->getName()}]");
        }

        if (! is_array($this->authorization)) {
            return AccessDecisions::narrow($this->evaluate($this->authorization), owner: "the action [{$this->getName()}]");
        }

        $subject = $this->authorization['arguments'] ?? $this->getRecord() ?? $this->getRecordClass();
        $firstDeniedResponse = null;
        $response = null;

        foreach ($this->authorization['abilities'] as $ability) {
            $response = $this->inspectAuthorizationAbility($ability, $subject);

            if ($this->authorization['type'] === 'any') {
                if ($response->isGranted) {
                    return $response;
                }

                $firstDeniedResponse ??= $response;

                continue;
            }

            if (! $response->isGranted) {
                return $response;
            }
        }

        if ($this->authorization['type'] === 'any') {
            return $firstDeniedResponse ?? AccessDecisions::make(isGranted: false);
        }

        return $response ?? AccessDecisions::make(isGranted: true);
    }

    /**
     * A denial carrying the message a user reads, the action's own `authorizationMessage()` winning over a `DenyResponse`'s.
     *
     * @throws LogicException when a denial has no message to show
     */
    public function getAuthorizationResponseWithMessage(): AccessDecision
    {
        $response = $this->getAuthorizationResponse();

        if ($response->isGranted) {
            return $response;
        }

        $message = $this->evaluate($this->authorizationMessage);

        if (filled($message)) {
            $denial = DenyResponse::make('', $message)->key($response instanceof DenyResponse ? $response->getKey() : null);
            $denial->strategy = $response->strategy;
            $denial->votes = $response->votes;

            return $denial;
        }

        if (blank($this->getDenialMessage($response))) {
            throw new LogicException('An authorization was denied without a message.');
        }

        return $response;
    }

    public function authorizationMessage(string|TranslatableInterface|Closure|null $message): static
    {
        $this->authorizationMessage = $message;

        return $this;
    }

    public function getAuthorizationMessage(): string|Markup|null
    {
        return $this->translateText($this->evaluate($this->authorizationMessage));
    }

    public function authorizationTooltip(bool|Closure $condition = true): static
    {
        $this->hasAuthorizationTooltip = $condition;

        return $this;
    }

    public function authorizationNotification(bool|Closure $condition = true): static
    {
        $this->hasAuthorizationNotification = $condition;

        return $this;
    }

    public function hasAuthorizationTooltip(): bool
    {
        return (bool) $this->evaluate($this->hasAuthorizationTooltip);
    }

    public function hasAuthorizationNotification(): bool
    {
        return (bool) $this->evaluate($this->hasAuthorizationNotification);
    }

    public function isAuthorizedOrNotHiddenWhenUnauthorized(): bool
    {
        if (! $this->hasAuthorizationTooltip() && ! $this->hasAuthorizationNotification()) {
            return $this->isAuthorized();
        }

        $response = $this->getAuthorizationResponse();

        if ($response->isGranted) {
            return true;
        }

        return filled($this->getDenialMessage($response)) || filled($this->getAuthorizationMessage());
    }

    public function authorizeIndividualRecords(bool|string|UnitEnum|Closure|null $callback = true): static
    {
        $this->authorizeIndividualRecords = $callback;

        return $this;
    }

    /**
     * The decision for one selected record: the stored ability asked about it, else the stored closure, else the
     * host's resolver, each closure evaluated with the record by name and by its class.
     *
     * @throws LogicException when neither the action nor its host gives a closure
     */
    public function getIndividualRecordAuthorizationResponse(object $record): AccessDecision
    {
        if (is_string($this->authorizeIndividualRecords) || ($this->authorizeIndividualRecords instanceof UnitEnum)) {
            return $this->inspectAuthorizationAbility(
                $this->normalizeAuthorizationAbility($this->authorizeIndividualRecords),
                $record,
                instead: 'authorizeIndividualRecords() with a closure',
            );
        }

        $resolver = ($this->authorizeIndividualRecords instanceof Closure)
            ? $this->authorizeIndividualRecords
            : $this->getLiveComponentOrNull()?->getDefaultActionIndividualRecordAuthorizationResponseResolver($this);

        if (! $resolver instanceof Closure) {
            throw new LogicException('No function was passed to [authorizeIndividualRecords()].');
        }

        return AccessDecisions::narrow(
            $this->evaluate($resolver, namedInjections: ['record' => $record], typedInjections: [$record::class => $record]),
            owner: "a record of the action [{$this->getName()}]",
        );
    }

    public function shouldAuthorizeIndividualRecords(): bool
    {
        return filled($this->authorizeIndividualRecords) && ($this->authorizeIndividualRecords !== false);
    }

    public function hasAuthorization(): bool
    {
        return $this->authorization !== null
            || $this->authorizeIndividualRecords !== null
            || $this->hasAuthorizationNotification !== false
            || $this->hasAuthorizationTooltip !== false
            || $this->authorizationMessage !== null;
    }

    /**
     * The message a user reads for a denial: a `DenyResponse`'s closure evaluated with the counts, else its static
     * message, translated; `null` for any other decision, whose voters' reasons are developer text.
     *
     * @internal
     */
    public function getDenialMessage(AccessDecision $response, int $count = 1, int $total = 1): string|Markup|null
    {
        if (! $response instanceof DenyResponse) {
            return null;
        }

        $closure = $response->getMessageClosure();

        if (! $closure instanceof Closure) {
            return $this->translateText($response->message($count, $total));
        }

        $message = $this->evaluate($closure, [
            'count' => $count,
            'failureCount' => $count,
            'isAll' => $count === $total,
            'total' => $total,
            'totalCount' => $total,
        ]) ?? $response->message($count, $total);

        if ($message === null) {
            return (($count === 1) && ($total === 1)) ? null : $this->getDenialMessage($response);
        }

        if (! is_string($message) && ! $message instanceof Markup && ! $message instanceof Template && ! $message instanceof TranslatableInterface) {
            throw new LogicException(sprintf('The denial message of the action [%s] answered a [%s]: answer human text or null.', $this->getName(), get_debug_type($message)));
        }

        return $this->translateText($this->renderTemplate($message));
    }

    /**
     * Each ability as the attribute `isGranted()` takes: an enum as its value or its name, a string or another object,
     * such as an expression, as given.
     *
     * @return list<mixed>
     */
    private function normalizeAuthorizationAbilities(mixed $abilities): array
    {
        return array_map(
            $this->normalizeAuthorizationAbility(...),
            is_array($abilities) ? array_values($abilities) : [$abilities],
        );
    }

    private function normalizeAuthorizationAbility(mixed $ability): mixed
    {
        return match (true) {
            $ability instanceof BackedEnum => (string) $ability->value,
            $ability instanceof UnitEnum => $ability->name,
            default => $ability,
        };
    }

    /**
     * @param string $instead the call that answers without a checker, as the refusal names it
     */
    private function inspectAuthorizationAbility(mixed $ability, mixed $subject, string $instead = 'authorize() with a bool or a closure'): AccessDecision
    {
        $checker = $this->authorizationChecker ?? throw new LogicException(sprintf(
            'The action [%s] authorizes the ability [%s], which only the authorization checker answers: install symfony/security-bundle and register its SecurityBundle, or %s.',
            $this->getName(),
            is_string($ability) ? $ability : get_debug_type($ability),
            $instead,
        ));

        return AccessDecisions::ask($checker, $ability, $subject);
    }
}

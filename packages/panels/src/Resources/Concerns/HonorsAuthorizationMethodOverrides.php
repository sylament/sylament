<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Concerns;

use ReflectionMethod;
use Sylament\Support\Authorization\AccessDecisions;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use UnitEnum;

/**
 * @internal the path on which a resource's and a relationship table's response methods honor an application's `can*()` override
 */
trait HonorsAuthorizationMethodOverrides
{
    /**
     * @var array<string, array{0: ?object, 1: AccessDecision}>
     */
    protected array $authorizationMethodOverridesInProgress = [];

    abstract public function getAuthorizationResponse(string|UnitEnum $action, ?object $record = null): AccessDecision;

    /**
     * Keeps an application's `can*()` override answering on the response methods' path: it may deny what the voters
     * allow, never allow what they deny.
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
     * Lets an overridden `can*()` method deny a granted response, the parent `can*()` it calls answering that response.
     */
    private function applyAuthorizationMethodOverride(string $method, AccessDecision $response, ?object $record): AccessDecision
    {
        if (! $response->isGranted) {
            return $response;
        }

        if (! $this->isAuthorizationMethodOverridden($method)) {
            return $response;
        }

        $key = static::class . '::' . $method;

        // The override asks the very gate that is asking it, whose own answer is the one it narrows.
        if (array_key_exists($key, $this->authorizationMethodOverridesInProgress)) {
            return $response;
        }

        $this->authorizationMethodOverridesInProgress[$key] = [$record, $response];

        try {
            return ($this->{$method}(...array_filter([$record])) === true) ? $response : AccessDecisions::make(isGranted: false);
        } finally {
            unset($this->authorizationMethodOverridesInProgress[$key]);
        }
    }

    /**
     * Whether a subclass of the class composing this trait declares the method.
     */
    private function isAuthorizationMethodOverridden(string $method): bool
    {
        return new ReflectionMethod($this, $method)->getDeclaringClass()->getName() !== self::class;
    }
}

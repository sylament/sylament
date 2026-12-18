<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns\Concerns;

use BackedEnum;
use Closure;
use LogicException;
use Symfony\Component\Security\Core\Authorization\AccessDecision;

trait CanBeAuthorized
{
    protected string|Closure|bool|null $authorization = null;

    public function authorize(string|BackedEnum|Closure|bool|null $ability = 'update'): static
    {
        if ($ability instanceof BackedEnum) {
            $ability = (string) $ability->value;
        }

        $this->authorization = $ability;

        return $this;
    }

    public function getAuthorizationResponse(): AccessDecision
    {
        if ($this->authorization === null) {
            return $this->makeAuthorizationDecision(true);
        }

        if (is_string($this->authorization)) {
            return $this->askAuthorizationChecker($this->authorization);
        }

        return $this->narrowAuthorizationAnswer($this->evaluate($this->authorization));
    }

    public function isAuthorized(): bool
    {
        return $this->getAuthorizationResponse()->isGranted;
    }

    public function isDisabled(): bool
    {
        if (parent::isDisabled()) {
            return true;
        }

        if (!$this->getRecord()) {
            return false;
        }

        return !$this->isAuthorized();
    }

    private function narrowAuthorizationAnswer(mixed $response): AccessDecision
    {
        return match (true) {
            $response instanceof AccessDecision && isset($response->isGranted) => $response,
            is_bool($response) => $this->makeAuthorizationDecision($response),
            $response === null => $this->makeAuthorizationDecision(false),
            default => throw new LogicException(sprintf(
                'The authorize() closure of the column [%s] must answer a bool, null or an AccessDecision whose isGranted is set, [%s] given.',
                $this->getName(),
                get_debug_type($response),
            )),
        };
    }

    private function askAuthorizationChecker(string $ability): AccessDecision
    {
        $checker = $this->authorizationChecker
            ?? throw new LogicException(sprintf(
                'The column [%s] asks the ability [%s], which needs the authorization checker; install symfony/security-bundle, or give authorize() true, false or a closure.',
                $this->getName(),
                $ability,
            ));

        $decision = new AccessDecision();
        $decision->isGranted = $checker->isGranted($ability, $this->getRecord(), $decision);

        return $decision;
    }

    private function makeAuthorizationDecision(bool $isGranted): AccessDecision
    {
        $decision = new AccessDecision();
        $decision->isGranted = $isGranted;

        return $decision;
    }
}

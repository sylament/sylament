<?php

declare(strict_types=1);

namespace Sylament\Support\Authorization;

use Closure;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * A denial carrying a key that groups it and a message a user reads, never a voter's reasons.
 */
class DenyResponse extends AccessDecision
{
    public bool $isGranted = false;

    protected ?string $key = null;

    protected string|TranslatableInterface|null $message = null;

    protected ?Closure $getMessageUsing = null;

    final public function __construct() {}

    public static function make(string $key, string|TranslatableInterface|Closure $message): static
    {
        $static = new static();
        $static->key($key);

        if ($message instanceof Closure) {
            $static->getMessageUsing($message);
        } else {
            $static->message = $message;
        }

        return $static;
    }

    public function key(?string $key): static
    {
        $this->key = $key;

        return $this;
    }

    public function getKey(): ?string
    {
        return $this->key;
    }

    public function getMessageUsing(?Closure $callback): static
    {
        $this->getMessageUsing = $callback;

        return $this;
    }

    /**
     * The static message; a message closure is evaluated by the action that reads the denial, with the counts.
     */
    public function message(int $count = 1, int $total = 1): string|TranslatableInterface|null
    {
        return $this->message;
    }

    /**
     * @internal
     */
    public function getMessageClosure(): ?Closure
    {
        return $this->getMessageUsing;
    }
}

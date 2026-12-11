<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Closure;
use Sylament\Actions\Action;
use Sylament\Schemas\Schema;

trait CanBeMounted
{
    protected ?Closure $mountUsing = null;

    /**
     * @param array<string, mixed> $parameters
     */
    public function mount(array $parameters): mixed
    {
        return $this->evaluate($this->getMountUsing(), $parameters);
    }

    public function mountUsing(?Closure $callback): static
    {
        $this->mountUsing = $callback;

        return $this;
    }

    /**
     * @param array<string, mixed>|Closure|null $data
     */
    public function fillForm(array|Closure|null $data): static
    {
        $this->mountUsing(static function (Action $action, ?Schema $schema) use ($data): void {
            $schema?->fill($action->evaluate($data, ['form' => $schema, 'schema' => $schema]));
        });

        return $this;
    }

    public function getMountUsing(): Closure
    {
        return $this->mountUsing ?? static fn(?Schema $schema = null): ?Schema => $schema?->fill();
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

trait EvaluatesItemState
{
    /**
     * What a getter injects into its closure: the item it was asked about, or nothing when it was asked about none,
     * which leaves the closure the component's own `$state`.
     *
     * @return array{state?: mixed, relatedRecord?: object|null}
     */
    protected function getStateEvaluationParameters(mixed $state, ?object $relatedRecord, bool $hasState): array
    {
        if (! $hasState) {
            return [];
        }

        return [
            'state' => $state,
            'relatedRecord' => $relatedRecord,
        ];
    }
}

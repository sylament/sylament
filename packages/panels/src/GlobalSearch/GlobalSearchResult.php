<?php

declare(strict_types=1);

namespace Sylament\Panels\GlobalSearch;

use LogicException;
use Sylament\Actions\Action;
use Sylament\Support\Enums\Size;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

class GlobalSearchResult
{
    /**
     * @var array<Action>
     */
    public readonly array $actions;

    /**
     * @param array<string, string|TranslatableInterface>|list<string|TranslatableInterface> $details
     * @param array<Action> $actions
     */
    public function __construct(
        public readonly string|Markup|TranslatableInterface $title,
        public readonly string $url,
        public readonly array $details = [],
        array $actions = [],
    ) {
        $this->actions = array_map(
            function (Action $action): Action {
                // The search mounts no action, so a click that opens no url and dispatches nothing has no answer;
                // the url is tested for having been set, never evaluated, so the check needs no record.
                if (
                    ! $action->hasUrl()
                    && $action->isLiveComponentClickHandlerEnabled()
                    && $action->getEvent() === null
                    && $action->getClientClickHandler() === null
                    && ! $action->hasClose()
                ) {
                    throw new LogicException(sprintf('The global search result action [%s] needs a url() or a dispatch(): the search mounts no action.', $action->getName()));
                }

                return $action
                    ->defaultTemplate(Action::LINK_TEMPLATE)
                    ->defaultSize(Size::Small);
            },
            $actions,
        );
    }

    /**
     * @return array<Action>
     */
    public function getVisibleActions(): array
    {
        return array_filter($this->actions, fn(Action $action): bool => $action->isVisible());
    }

    public function hasDetailLabels(): bool
    {
        return $this->details !== [] && ! array_is_list($this->details);
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\Authorization;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Tests\Fixtures\Entity\Article;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Renders the actions it is mounted with by name, each in a slot of its own, over the first seeded `Article`, which
 * `PublishVoter` lets only an admin publish: `publish` asks that of the article, `archive` an ability no voter
 * supports, `draft` asks it of the `Article` class, having no record, `publishListed` asks it of a list naming that
 * class, given as its arguments in place of the article, `publishArticles` of the class given so, `publishByCheck`
 * asks an `EditorialCheck` object, `publishOrArchive` any of both abilities and `publishAndArchive` both; `answer`
 * answers what its `answer` prop names (`an int`, `a Vote`, `an undecided AccessDecision`, `null`); the
 * `publishWith…` variants add a tooltip or a notification, with a message or none, `lock` and `lockWithMessage` deny
 * through a `DenyResponse`, the second with a message of its own, `lockByCount` through one whose message is a
 * closure of the counts, `openWith…` are links, `publishUnchecked` has its checker taken away, and
 * `publishByOwnChecker` asks a checker of its own that answers without filling the decision.
 */
#[AsLiveComponent(name: 'Actions:AuthorizationHost', template: '@Fixtures/actions/AuthorizationHost.html.twig')]
class AuthorizationHost implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    public const string MESSAGE = 'Only an editor publishes this article.';

    /**
     * @var list<string>
     */
    #[LiveProp]
    public array $actionNames = [];

    #[LiveProp]
    public string $answer = 'null';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function publishAction(): Action
    {
        return $this->onArticle(Action::make('publish'))->authorize('publish');
    }

    public function archiveAction(): Action
    {
        return $this->onArticle(Action::make('archive'))->authorize('archive');
    }

    public function draftAction(): Action
    {
        return Action::make('draft')->recordClass(Article::class)->authorize('publish');
    }

    public function publishListedAction(): Action
    {
        return $this->onArticle(Action::make('publishListed'))->authorize('publish', [Article::class]);
    }

    public function publishArticlesAction(): Action
    {
        return Action::make('publishArticles')->authorize('publish', Article::class);
    }

    public function publishByCheckAction(): Action
    {
        return $this->onArticle(Action::make('publishByCheck'))->authorize(new EditorialCheck());
    }

    public function publishOrArchiveAction(): Action
    {
        return $this->onArticle(Action::make('publishOrArchive'))->authorizeAny(['archive', 'publish']);
    }

    public function publishAndArchiveAction(): Action
    {
        return $this->onArticle(Action::make('publishAndArchive'))->authorize(['publish', 'archive']);
    }

    public function answerAction(): Action
    {
        return Action::make('answer')->authorize(fn(): mixed => match ($this->answer) {
            'an int' => 1,
            'a Vote' => new Vote(),
            'an undecided AccessDecision' => new AccessDecision(),
            default => null,
        });
    }

    public function publishWithTooltipAction(): Action
    {
        return $this->publishAction()->name('publishWithTooltip')->authorizationTooltip()->authorizationMessage(self::MESSAGE);
    }

    public function publishWithNotificationAction(): Action
    {
        return $this->publishAction()->name('publishWithNotification')->authorizationNotification()->authorizationMessage(self::MESSAGE);
    }

    public function publishWithBareTooltipAction(): Action
    {
        return $this->publishAction()->name('publishWithBareTooltip')->authorizationTooltip();
    }

    public function lockAction(): Action
    {
        return Action::make('lock')
            ->authorize(static fn(): DenyResponse => DenyResponse::make('locked', 'Its editor has locked it.'))
            ->authorizationTooltip();
    }

    public function lockWithMessageAction(): Action
    {
        return $this->lockAction()->name('lockWithMessage')->authorizationMessage('Ask its editor to unlock it.');
    }

    public function lockByCountAction(): Action
    {
        return Action::make('lockByCount')
            ->authorize(static fn(): DenyResponse => DenyResponse::make('locked', static fn(int $count, int $total): string => "Its editor has locked {$count} of {$total}."))
            ->authorizationTooltip();
    }

    public function openWithTooltipAction(): Action
    {
        return $this->publishWithTooltipAction()->name('openWithTooltip')->url('/articles/publish');
    }

    public function openWithNotificationAction(): Action
    {
        return $this->publishWithNotificationAction()->name('openWithNotification')->url('/articles/publish');
    }

    public function publishUncheckedAction(): Action
    {
        $action = $this->publishAction()->name('publishUnchecked');
        $action->setAuthorizationChecker(null);

        return $action;
    }

    public function publishByOwnCheckerAction(): Action
    {
        $action = $this->publishAction()->name('publishByOwnChecker');
        $action->setAuthorizationChecker(new class implements AuthorizationCheckerInterface {
            public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
            {
                return $attribute === 'publish';
            }
        });

        return $action;
    }

    private function onArticle(Action $action): Action
    {
        return $action->record(fn(): ?Article => $this->entityManager->getRepository(Article::class)->findOneBy([]));
    }
}

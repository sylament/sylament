<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\Authorization;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\RateLimiter\Exception\RateLimitExceededException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A host over the seeded `Article`s, whose actions record in the request's {@see HookLog} what ran: `export` runs
 * twice a minute and records the seconds and minutes its rate-limited notification is handed, `exportArticle` twice a
 * minute on whichever article its `article` argument names, `exportReport` opens a
 * modal and runs once a minute, `exportUnlimited` has no limit and `exportUnlimitedByZero` a limit of 0,
 * `exportRetitled` runs once a minute with its rate-limited notification retitled from the exception and given a body,
 * and `exportSilenced` once a minute with that notification switched off. Its form's `title` field holds `stamp`, which
 * opens a modal and runs once a minute.
 */
#[AsLiveComponent(name: 'Actions:RateLimitedHost', template: '@Fixtures/actions/MountedActionsHost.html.twig')]
class RateLimitedHost implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HookLog $hookLog,
    ) {}

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('title')->registerActions([
                    $this->recorded(Action::make('stamp'))
                        ->rateLimit(1)
                        ->modalHeading('Stamp'),
                ]),
            ]);
    }

    public function exportAction(): Action
    {
        return $this->recorded(Action::make('export'))
            ->rateLimit(2)
            ->rateLimitedNotification(function (int $seconds, int $minutes): null {
                $this->hookLog->record(sprintf('throttled for %d seconds, %d minutes', $seconds, $minutes));

                return null;
            });
    }

    public function exportArticleAction(): Action
    {
        return Action::make('exportArticle')
            ->record(fn(array $arguments): ?Article => $this->article($arguments))
            ->rateLimit(2)
            ->action(function (Article $record): void {
                $this->hookLog->record(sprintf('exportArticle: %s', $record->title));
            });
    }

    public function exportReportAction(): Action
    {
        return $this->recorded(Action::make('exportReport'))
            ->rateLimit(1)
            ->modalHeading('Export the report');
    }

    public function exportUnlimitedAction(): Action
    {
        return $this->recorded(Action::make('exportUnlimited'));
    }

    public function exportUnlimitedByZeroAction(): Action
    {
        return $this->recorded(Action::make('exportUnlimitedByZero'))->rateLimit(0);
    }

    public function exportRetitledAction(): Action
    {
        return $this->recorded(Action::make('exportRetitled'))
            ->rateLimit(1)
            ->rateLimitedNotificationTitle(static fn(RateLimitExceededException $exception): string => sprintf('Limited to %d a minute', $exception->getLimit()))
            ->rateLimitedNotification(static fn(Notification $notification): Notification => $notification->body('Try the export later.'));
    }

    public function exportSilencedAction(): Action
    {
        return $this->recorded(Action::make('exportSilenced'))
            ->rateLimit(1)
            ->rateLimitedNotification(null);
    }

    /**
     * The article the `article` argument names, an absent or malformed one naming none.
     *
     * @param array<mixed> $arguments
     */
    private function article(array $arguments): ?Article
    {
        $key = $arguments['article'] ?? null;

        if (is_string($key) && ctype_digit($key)) {
            $key = (int) $key;
        }

        return is_int($key) ? $this->entityManager->find(Article::class, $key) : null;
    }

    private function recorded(Action $action): Action
    {
        return $action->action(function (Action $action): void {
            $this->hookLog->record($action->getName());
        });
    }
}

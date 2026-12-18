<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\Authorization;

use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Schemas\ExposedMethodField;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\UploadReceivingField;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A host whose actions `PublishVoter` lets only an admin run, each asking `publish` of the `Article` class and
 * recording in the request's {@see HookLog} what ran: `review` opens a modal whose form holds a `note` recording its
 * update, an exposed-method field and an upload field, with an unrestricted `approve` modal above it; `publishNow`
 * runs without a modal, plain, with a tooltip or with a notification; `publishLater` opens a modal and sends the
 * unauthorized notification, retitled from its denial by `publishLaterRetitled` and switched off by
 * `publishLaterSilenced`; `tune` opens a modal that anyone may run unless its call's `tone` is `forged`. Its form's
 * `title` field holds an `edit` action with a `confirm` modal action above it.
 */
#[AsLiveComponent(name: 'Actions:GuardedStackHost', template: '@Fixtures/actions/GuardedStackHost.html.twig')]
class GuardedStackHost implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    public const string MESSAGE = 'Only an editor publishes articles.';

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function __construct(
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
                    $this->recorded(Action::make('edit'))
                        ->authorize('publish', Article::class)
                        ->modalHeading('Edit')
                        ->registerModalActions([
                            $this->recorded(Action::make('confirm')),
                        ]),
                ]),
            ]);
    }

    public function reviewAction(): Action
    {
        return $this->recorded(Action::make('review'))
            ->authorize('publish', Article::class)
            ->modalHeading('Review')
            ->schema([
                TextInput::make('note')->afterStateUpdated(function (): void {
                    $this->hookLog->record('note updated');
                }),
                ExposedMethodField::make('greeter'),
                UploadReceivingField::make('attachment'),
            ])
            ->registerModalActions([
                $this->recorded(Action::make('approve'))
                    ->modalHeading('Approve')
                    ->mountUsing(function (): void {
                        $this->hookLog->record('approve mounted');
                    }),
            ]);
    }

    public function publishNowAction(): Action
    {
        return $this->recorded(Action::make('publishNow'))->authorize('publish', Article::class);
    }

    public function publishNowWithTooltipAction(): Action
    {
        return $this->publishNowAction()->name('publishNowWithTooltip')->authorizationTooltip()->authorizationMessage(self::MESSAGE);
    }

    public function publishNowWithNotificationAction(): Action
    {
        return $this->publishNowAction()->name('publishNowWithNotification')->authorizationNotification()->authorizationMessage(self::MESSAGE);
    }

    public function publishLaterAction(): Action
    {
        return $this->recorded(Action::make('publishLater'))
            ->authorize('publish', Article::class)
            ->authorizationNotification()
            ->authorizationMessage(self::MESSAGE)
            ->modalHeading('Publish later');
    }

    public function publishLaterRetitledAction(): Action
    {
        return $this->publishLaterAction()
            ->name('publishLaterRetitled')
            ->authorize(static fn(): DenyResponse => DenyResponse::make('embargoed', 'The article is under embargo.'))
            ->authorizationMessage(null)
            ->unauthorizedNotificationTitle(static fn(AccessDecision $response): string => sprintf('Refused as %s', $response instanceof DenyResponse ? $response->getKey() : 'a vote'))
            ->unauthorizedNotification(static fn(Notification $notification): Notification => $notification->body('Ask an editor.'));
    }

    public function publishLaterSilencedAction(): Action
    {
        return $this->publishLaterAction()->name('publishLaterSilenced')->unauthorizedNotification(null);
    }

    public function tuneAction(): Action
    {
        return Action::make('tune')
            ->authorize(static fn(array $arguments): bool => ($arguments['tone'] ?? 'calm') !== 'forged')
            ->authorizationNotification()
            ->authorizationMessage(self::MESSAGE)
            ->modalHeading('Tune')
            ->action(function (array $arguments): void {
                $this->hookLog->record(sprintf('tune: %s', is_string($arguments['tone'] ?? null) ? $arguments['tone'] : 'calm'));
            });
    }

    private function recorded(Action $action): Action
    {
        return $action->action(function (Action $action): void {
            $this->hookLog->record($action->getName());
        });
    }
}

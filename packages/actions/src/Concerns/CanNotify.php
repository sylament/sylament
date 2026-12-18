<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Closure;
use Sylament\Notifications\Notification;
use Sylament\Support\Twig\Template;
use Symfony\Component\RateLimiter\Exception\RateLimitExceededException;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

trait CanNotify
{
    protected string|TranslatableInterface|Closure|null $successNotificationTitle = null;

    protected string|TranslatableInterface|Closure|null $failureNotificationTitle = null;

    protected Notification|Closure|null $successNotification = null;

    protected bool $isSuccessNotificationDisabled = false;

    protected Notification|Closure|null $failureNotification = null;

    protected bool $isFailureNotificationDisabled = false;

    protected Notification|Closure|null $unauthorizedNotification = null;

    protected bool $isUnauthorizedNotificationDisabled = false;

    protected string|TranslatableInterface|Closure|null $unauthorizedNotificationTitle = null;

    protected Notification|Closure|null $rateLimitedNotification = null;

    protected bool $isRateLimitedNotificationDisabled = false;

    protected string|TranslatableInterface|Closure|null $rateLimitedNotificationTitle = null;

    protected string|Markup|Template|TranslatableInterface|Closure|null $failureNotificationBody = null;

    protected string|TranslatableInterface|Closure|null $missingBulkAuthorizationFailureNotificationMessage = null;

    protected string|TranslatableInterface|Closure|null $missingBulkProcessingFailureNotificationMessage = null;

    public function successNotificationTitle(string|TranslatableInterface|Closure|null $title): static
    {
        $this->successNotificationTitle = $title;

        return $this;
    }

    public function failureNotificationTitle(string|TranslatableInterface|Closure|null $title): static
    {
        $this->failureNotificationTitle = $title;

        return $this;
    }

    public function failureNotificationBody(string|Markup|Template|TranslatableInterface|Closure|null $body): static
    {
        $this->failureNotificationBody = $body;

        return $this;
    }

    public function missingBulkAuthorizationFailureNotificationMessage(string|TranslatableInterface|Closure|null $message): static
    {
        $this->missingBulkAuthorizationFailureNotificationMessage = $message;

        return $this;
    }

    public function missingBulkProcessingFailureNotificationMessage(string|TranslatableInterface|Closure|null $message): static
    {
        $this->missingBulkProcessingFailureNotificationMessage = $message;

        return $this;
    }

    public function successNotification(Notification|Closure|null $notification): static
    {
        $this->successNotification = $notification;
        $this->isSuccessNotificationDisabled = $notification === null;

        return $this;
    }

    public function failureNotification(Notification|Closure|null $notification): static
    {
        $this->failureNotification = $notification;
        $this->isFailureNotificationDisabled = $notification === null;

        return $this;
    }

    public function getSuccessNotificationTitle(): ?string
    {
        $title = $this->evaluate($this->successNotificationTitle);

        return $this->translateText($title);
    }

    public function getFailureNotificationTitle(): ?string
    {
        $title = $this->evaluate($this->failureNotificationTitle, $this->getFailureNotificationNamedInjections());

        return $this->translateText($title);
    }

    /**
     * The custom body when one is set, as HTML, as `Notification::body()` takes a string; else each
     * reported failure message as a paragraph, a string escaped and a `Markup` kept. The notification
     * sanitizes the result as it does every body.
     */
    public function getFailureNotificationBody(): ?Markup
    {
        $body = $this->translateText($this->renderTemplate($this->evaluate($this->failureNotificationBody, $this->getFailureNotificationNamedInjections())));

        if (filled($body)) {
            return ($body instanceof Markup) ? $body : new Markup($body, 'UTF-8');
        }

        $messages = [
            ...$this->bulkAuthorizationFailureMessages,
            ...$this->getMissingFailureMessage($this->missingBulkAuthorizationFailureNotificationMessage, $this->bulkAuthorizationFailureWithoutMessageCount),
            ...$this->getBulkProcessingFailureMessages(),
            ...$this->getMissingFailureMessage($this->missingBulkProcessingFailureNotificationMessage, $this->bulkProcessingFailureWithoutMessageCount),
        ];

        if ($messages === []) {
            return null;
        }

        return new Markup(implode('', array_map(
            fn(string|Markup $message): string => '<p>' . $this->escapeMessage($message) . '</p>',
            $messages,
        )), 'UTF-8');
    }

    /**
     * @return list<string|Markup>
     */
    private function getMissingFailureMessage(string|TranslatableInterface|Closure|null $message, int $count): array
    {
        if ($count === 0) {
            return [];
        }

        $message = $this->translateText($this->renderTemplate($this->evaluate($message, [
            'count' => $count,
            'failureCount' => $count,
            'isAll' => $count === $this->totalSelectedRecordsCount,
            'total' => $this->totalSelectedRecordsCount,
            'totalCount' => $this->totalSelectedRecordsCount,
        ])));

        return filled($message) ? [$message] : [];
    }

    private function escapeMessage(string|Markup $message): Markup
    {
        return $message instanceof Markup
            ? $message
            : new Markup(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), 'UTF-8');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getFailureNotificationNamedInjections(): array
    {
        $processingFailureMessages = $this->getBulkProcessingFailureMessages();

        return [
            'authorizationFailureMessages' => $this->bulkAuthorizationFailureMessages,
            'failureCount' => $this->totalSelectedRecordsCount - $this->successfulSelectedRecordsCount,
            'failureMessages' => [...$this->bulkAuthorizationFailureMessages, ...$processingFailureMessages],
            'isAll' => $this->successfulSelectedRecordsCount === 0,
            'missingAuthorizationFailureMessageCount' => $this->bulkAuthorizationFailureWithoutMessageCount,
            'missingProcessingFailureMessageCount' => $this->bulkProcessingFailureWithoutMessageCount,
            'processingFailureMessages' => $processingFailureMessages,
            'successCount' => $this->successfulSelectedRecordsCount,
            'totalCount' => $this->totalSelectedRecordsCount,
        ];
    }

    public function sendSuccessNotification(): static
    {
        if ($this->isSuccessNotificationDisabled || !class_exists(Notification::class)) {
            return $this;
        }

        $notification = Notification::make()
            ->success()
            ->title($this->getSuccessNotificationTitle());

        $notification = $this->evaluate($this->successNotification, ['notification' => $notification]) ?? $notification;

        if (blank($notification->getTitle())) {
            return $this;
        }

        $notification->send();

        return $this;
    }

    public function sendFailureNotification(): static
    {
        if ($this->isFailureNotificationDisabled || !class_exists(Notification::class)) {
            return $this;
        }

        $notification = Notification::make();

        if ($this->canAccessSelectedRecords() && $this->successfulSelectedRecordsCount > 0) {
            $notification->warning();
        } else {
            $notification->danger();
        }

        $notification
            ->title($this->getFailureNotificationTitle())
            ->body($this->getFailureNotificationBody()?->__toString())
            ->persistent();

        $notification = $this->evaluate($this->failureNotification, [
            ...$this->getFailureNotificationNamedInjections(),
            'notification' => $notification,
        ]) ?? $notification;

        if (blank($notification->getTitle())) {
            return $this;
        }

        $notification->send();

        return $this;
    }

    public function unauthorizedNotification(Notification|Closure|null $notification): static
    {
        $this->unauthorizedNotification = $notification;
        $this->isUnauthorizedNotificationDisabled = $notification === null;

        return $this;
    }

    public function unauthorizedNotificationTitle(string|TranslatableInterface|Closure|null $title): static
    {
        $this->unauthorizedNotificationTitle = $title;

        return $this;
    }

    public function getUnauthorizedNotificationTitle(AccessDecision $response): string|Markup|null
    {
        return $this->translateText($this->evaluate($this->unauthorizedNotificationTitle, [
            'response' => $response,
        ]));
    }

    public function sendUnauthorizedNotification(AccessDecision $response): static
    {
        if ($this->isUnauthorizedNotificationDisabled || !class_exists(Notification::class)) {
            return $this;
        }

        $title = $this->getUnauthorizedNotificationTitle($response) ?? $this->getDenialMessage($response);

        $notification = Notification::make()
            ->danger()
            ->title(($title instanceof Markup) ? (string) $title : $title)
            ->persistent();

        $notification = $this->evaluate($this->unauthorizedNotification, [
            'notification' => $notification,
            'response' => $response,
        ]) ?? $notification;

        if (blank($notification->getTitle())) {
            return $this;
        }

        $notification->send();

        return $this;
    }

    public function rateLimitedNotification(Notification|Closure|null $notification): static
    {
        $this->rateLimitedNotification = $notification;
        $this->isRateLimitedNotificationDisabled = $notification === null;

        return $this;
    }

    public function rateLimitedNotificationTitle(string|TranslatableInterface|Closure|null $title): static
    {
        $this->rateLimitedNotificationTitle = $title;

        return $this;
    }

    public function getRateLimitedNotificationTitle(RateLimitExceededException $exception): string|Markup|null
    {
        return $this->translateText($this->evaluate($this->rateLimitedNotificationTitle, $this->getRateLimitedNotificationNamedInjections($exception)));
    }

    public function sendRateLimitedNotification(RateLimitExceededException $exception): static
    {
        if ($this->isRateLimitedNotificationDisabled || !class_exists(Notification::class)) {
            return $this;
        }

        $injections = $this->getRateLimitedNotificationNamedInjections($exception);
        $parameters = ['minutes' => $injections['minutes'], 'seconds' => $injections['seconds']];
        $title = $this->getRateLimitedNotificationTitle($exception) ?? new TranslatableMessage('notifications.throttled.title', $parameters, 'sylament-actions');

        $notification = Notification::make()
            ->danger()
            ->title(($title instanceof Markup) ? (string) $title : $title)
            ->body(new TranslatableMessage('notifications.throttled.body', $parameters, 'sylament-actions'));

        $notification = $this->evaluate($this->rateLimitedNotification, [
            ...$injections,
            'notification' => $notification,
        ]) ?? $notification;

        $notification->send();

        return $this;
    }

    /**
     * @internal
     *
     * @return array{exception: RateLimitExceededException, minutes: int, seconds: int}
     */
    protected function getRateLimitedNotificationNamedInjections(RateLimitExceededException $exception): array
    {
        $seconds = max(0, $exception->getRetryAfter()->getTimestamp() - time());

        return [
            'exception' => $exception,
            'minutes' => (int) ceil($seconds / 60),
            'seconds' => $seconds,
        ];
    }
}

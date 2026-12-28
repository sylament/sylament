<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Http\Controllers;

use Sylament\Notifications\Notification;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\Http\Responses\Contracts\BlockEmailChangeVerificationResponse;
use Sylament\Panels\Auth\PendingEmailChanges;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Stops the change of address that the signed-in user was warned about at their current one.
 */
class BlockEmailChangeVerificationController
{
    public function __construct(
        private readonly AccountUsers $users,
        private readonly AccountLinks $links,
        private readonly AccountLimiter $limiter,
        private readonly PendingEmailChanges $pendingEmailChanges,
        private readonly BlockEmailChangeVerificationResponse $response,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $this->users->getUser();
        $this->links->verify($request, $this->users->getKey($user));

        $secondsUntilAvailable = $this->limiter->hitUser('block-email-change', $user, 6);

        if ($secondsUntilAvailable !== null) {
            throw new TooManyRequestsHttpException($secondsUntilAvailable);
        }

        $newEmail = $request->query->getString('email');

        // The user is locked while the change is removed, so the change link either finished before, and the address read here is the new one, or finds nothing pending.
        $isBlocked = $this->users->transaction($user, function () use ($request, $user, $newEmail): bool {
            $this->pendingEmailChanges->remove($request->query->getString('verification'));

            $email = (string) $this->users->read($user, 'email');

            // A user class may store the new address in lower case, and a change may be one of case alone.
            return $email === $request->query->getString('previousEmail') || mb_strtolower($email) !== mb_strtolower($newEmail);
        });

        $this->getNotification($isBlocked, $newEmail)->send();

        return $this->response->toResponse($request);
    }

    private function getNotification(bool $isBlocked, string $newEmail): Notification
    {
        $parameters = ['email' => htmlspecialchars($newEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')];

        if ($isBlocked) {
            return Notification::make()
                ->success()
                ->persistent()
                ->title(new TranslatableMessage('auth.http.controllers.block_email_change_verification_controller.notifications.blocked.title', [], 'sylament-panels'))
                ->body(new TranslatableMessage('auth.http.controllers.block_email_change_verification_controller.notifications.blocked.body', $parameters, 'sylament-panels'));
        }

        return Notification::make()
            ->danger()
            ->persistent()
            ->title(new TranslatableMessage('auth.http.controllers.block_email_change_verification_controller.notifications.failed.title', [], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.http.controllers.block_email_change_verification_controller.notifications.failed.body', $parameters, 'sylament-panels'));
    }
}

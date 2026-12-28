<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Http\Controllers;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Sylament\Notifications\Notification;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\Events\EmailChangeVerified;
use Sylament\Panels\Auth\Http\Responses\Contracts\EmailChangeVerificationResponse;
use Sylament\Panels\Auth\PendingEmailChanges;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Symfony\Component\HttpFoundation\Exception\SignedUriException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Moves the signed-in user to the new address whose link they opened.
 */
class EmailChangeVerificationController
{
    public function __construct(
        private readonly AccountUsers $users,
        private readonly AccountLinks $links,
        private readonly AccountLimiter $limiter,
        private readonly PendingEmailChanges $pendingEmailChanges,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EmailChangeVerificationResponse $response,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $this->users->getUser();
        $this->verifyLink($request, $user);

        $secondsUntilAvailable = $this->limiter->hitUser('verify-email-change', $user, 6);

        if ($secondsUntilAvailable !== null) {
            throw new TooManyRequestsHttpException($secondsUntilAvailable);
        }

        $this->changeEmail($request, $user, $request->query->getString('email'))->send();

        return $this->response->toResponse($request);
    }

    /**
     * @return Notification what became of the change
     */
    private function changeEmail(Request $request, UserInterface $user, string $newEmail): Notification
    {
        try {
            $previousEmail = $this->users->transaction($user, function () use ($request, $user, $newEmail): ?string {
                // Security: the user is locked and read again by now, so the link is checked against the address another request may have stored since.
                $this->verifyLink($request, $user);

                $fingerprint = $this->links->getFingerprint($request->getUri());

                if (! $this->pendingEmailChanges->has($fingerprint)) {
                    return null;
                }

                $this->pendingEmailChanges->remove($fingerprint);

                $owner = $this->users->find($user::class, ['email' => $newEmail]);

                // A database that ignores case finds the user themselves when only the case of the address changes.
                if ($owner instanceof UserInterface && $owner !== $user) {
                    return null;
                }

                $previousEmail = (string) $this->users->read($user, 'email');
                $this->users->write($user, 'email', $newEmail);

                if ($user instanceof MustVerifyEmail) {
                    $user->markEmailAsVerified();
                }

                return $previousEmail;
            });
        } catch (UniqueConstraintViolationException) {
            // Another account took the address between the look-up and the write, and the user keeps their own.
            return Notification::make()
                ->danger()
                ->title(new TranslatableMessage('auth.http.controllers.email_change_verification_controller.notifications.rejected.title', [], 'sylament-panels'))
                ->body(new TranslatableMessage('auth.http.controllers.email_change_verification_controller.notifications.rejected.body', [], 'sylament-panels'));
        }

        if ($previousEmail === null) {
            return Notification::make()
                ->danger()
                ->title(new TranslatableMessage('auth.http.controllers.email_change_verification_controller.notifications.unavailable.title', [], 'sylament-panels'))
                ->body(new TranslatableMessage('auth.http.controllers.email_change_verification_controller.notifications.unavailable.body', [], 'sylament-panels'));
        }

        if ($previousEmail !== '') {
            $this->eventDispatcher->dispatch(new EmailChangeVerified($user, $previousEmail));
        }

        return Notification::make()
            ->success()
            ->title(new TranslatableMessage('auth.http.controllers.email_change_verification_controller.notifications.verified.title', [], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.http.controllers.email_change_verification_controller.notifications.verified.body', ['email' => htmlspecialchars($newEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')], 'sylament-panels'));
    }

    /**
     * @throws SignedUriException when the link is forged, expired, another user's, or for an address the user no longer has
     */
    private function verifyLink(Request $request, UserInterface $user): void
    {
        $this->links->verify($request, $this->users->getKey($user), (string) $this->users->read($user, 'email'));
    }
}

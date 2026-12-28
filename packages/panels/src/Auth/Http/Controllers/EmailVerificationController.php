<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Http\Controllers;

use LogicException;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\Events\Verified;
use Sylament\Panels\Auth\Http\Responses\Contracts\EmailVerificationResponse;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Symfony\Component\HttpFoundation\Exception\SignedUriException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Answers the link of a verification email: marks the signed-in user's address verified when the link was signed for
 * that user and that address.
 */
class EmailVerificationController
{
    public function __construct(
        private readonly AccountUsers $users,
        private readonly AccountLinks $links,
        private readonly AccountLimiter $limiter,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EmailVerificationResponse $response,
    ) {}

    /**
     * @throws AccessDeniedException        for a guest, whom the firewall's entry point then sends to sign in
     * @throws SignedUriException           for a link that is forged, expired, or signed for another user or address
     * @throws TooManyRequestsHttpException past six links of the user in a minute
     */
    public function __invoke(Request $request): Response
    {
        $user = $this->users->getUser();

        if (! $user instanceof MustVerifyEmail) {
            throw new LogicException(sprintf('The user class "%s" names no email address to verify: implement %s on it.', $user::class, MustVerifyEmail::class));
        }

        $this->verifyLink($request, $user);

        $seconds = $this->limiter->hitUser('verifyEmail', $user, 6);

        if ($seconds !== null) {
            throw new TooManyRequestsHttpException($seconds);
        }

        $isNewlyVerified = $this->users->transaction($user, function () use ($request, $user): bool {
            // Security: the row is locked and read again by now, so an address another request stored meanwhile is not marked verified by a link to the old one.
            $this->verifyLink($request, $user);

            if ($user->hasVerifiedEmail()) {
                return false;
            }

            $user->markEmailAsVerified();

            return true;
        });

        if ($isNewlyVerified) {
            $this->eventDispatcher->dispatch(new Verified($user));
        }

        return $this->response->toResponse($request);
    }

    private function verifyLink(Request $request, MustVerifyEmail&UserInterface $user): void
    {
        $this->links->verify($request, $this->users->getKey($user), $user->getEmailForVerification());
    }
}

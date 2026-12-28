<?php

declare(strict_types=1);

namespace Sylament\Panels\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\UnitOfWork;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Auth\Http\Controllers\BlockEmailChangeVerificationController;
use Sylament\Panels\Auth\Http\Controllers\EmailChangeVerificationController;
use Sylament\Panels\Auth\Http\Controllers\EmailVerificationController;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use WeakMap;

/**
 * Puts the signed-in user's fields back to what is stored when a panel request that writes ends: SecurityBundle writes
 * the token's user into the session then, so an identifier or password a refused save left on it would sign the user
 * out on the next request.
 *
 * @internal
 */
class RestoreSignedInUserListener
{
    /**
     * The controllers of the links an account email carries, which write to the signed-in user outside a live request.
     */
    private const array LINK_CONTROLLERS = [
        EmailVerificationController::class,
        EmailChangeVerificationController::class,
        BlockEmailChangeVerificationController::class,
    ];

    /**
     * @var WeakMap<Request, array{user: UserInterface, manager: EntityManagerInterface, unitOfWork: UnitOfWork, embeddables: array<string, mixed>, fields: array<string, mixed>}>
     */
    private readonly WeakMap $loaded;

    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly ?ManagerRegistry $managerRegistry,
    ) {
        $this->loaded = new WeakMap();
    }

    /**
     * Keeps the values Doctrine loaded for the user, before UX hydrates a component and anything can write to them.
     */
    public function keep(ControllerEvent $event): void
    {
        $request = $event->getRequest();

        if (! $event->isMainRequest() || ! $this->writes($request)) {
            return;
        }

        $user = $this->tokenStorage->getToken()?->getUser();

        if (! $user instanceof UserInterface) {
            return;
        }

        $manager = $this->managerRegistry?->getManagerForClass($user::class);

        if (! $manager instanceof EntityManagerInterface || ! $manager->contains($user)) {
            return;
        }

        $metadata = $manager->getClassMetadata($user::class);
        $embeddables = [];

        foreach ($metadata->embeddedClasses as $property => $embeddable) {
            if ($embeddable->declaredField === null) {
                $embeddables[$property] = $metadata->getFieldValue($user, $property);
            }
        }

        $this->loaded[$request] = [
            'user' => $user,
            'manager' => $manager,
            'unitOfWork' => $manager->getUnitOfWork(),
            'embeddables' => $embeddables,
            'fields' => $manager->getUnitOfWork()->getOriginalEntityData($user),
        ];
    }

    public function putBack(ResponseEvent $event): void
    {
        $loaded = $this->loaded[$event->getRequest()] ?? null;

        if ($loaded === null) {
            return;
        }

        ['user' => $user, 'manager' => $manager, 'unitOfWork' => $unitOfWork] = $loaded;

        // Security: never a refresh(), which would hand this session a password another session stored meanwhile, so the change would not end it.
        $stored = match (true) {
            // A flush failed: it closed the manager, which the application may have reset since, or it never reached the database.
            ! $manager->isOpen(), $manager->getUnitOfWork() !== $unitOfWork, $unitOfWork->isScheduledForUpdate($user) => $loaded['fields'],
            $manager->contains($user) => $unitOfWork->getOriginalEntityData($user),
            default => null,
        };

        if ($stored === null) {
            return;
        }

        $metadata = $manager->getClassMetadata($user::class);

        // An embeddable comes before its fields, because a readonly one is replaced whole and refuses a write to them.
        foreach ([...$loaded['embeddables'], ...$stored] as $field => $value) {
            if ($metadata->hasField($field) && $metadata->getFieldValue($user, $field) !== $value) {
                $metadata->setFieldValue($user, $field, $value);
            }
        }
    }

    private function writes(Request $request): bool
    {
        return ($request->attributes->get('_canonical_route') ?? $request->attributes->get('_route')) === SylamentPanelsBundle::LIVE_ROUTE
            || in_array($request->attributes->get('_controller'), self::LINK_CONTROLLERS, true);
    }
}

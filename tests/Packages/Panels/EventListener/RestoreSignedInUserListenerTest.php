<?php

declare(strict_types=1);

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\EventListener\RestoreSignedInUserListener;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Resident;
use Sylament\Tests\Fixtures\Entity\ResidentAddress;
use Sylament\Tests\Fixtures\Entity\ResidentRole;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Members\EditMember;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Members\ListMembers;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Members\MemberConstraints;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
use Sylament\Tests\Fixtures\Panels\Doctrine\Standing;
use Sylament\Tests\Fixtures\Panels\GatedDesk\OpenPage;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

beforeEach(function (): void {
    $this->seed($this->ada = new Account('ada@example.com', 'hash', 'Ada'), new Account('bob@example.com', 'hash', 'Bob'));
    $this->client = $this::getContainer()->get('test.client');
    $this->client->loginUser($this->ada, 'account_desk');

    // Loads the desk's home as the client's next page: 200 while it is signed in, else a redirect to the login page.
    $this->loadNextPage = function (): int {
        $this->client->request('GET', '/account-desk');

        return $this->client->getResponse()->getStatusCode();
    };

    // Submits the edit page of Ada's own record.
    $this->saveOwnRecord = function (string $name, string $email): int {
        $this->createLiveComponent(EditMember::class, ['panelId' => 'profiles-desk-members', 'record' => (string) $this->ada->id], $this->client)
            ->set('data.name', $name)
            ->set('data.email', $email)
            ->call('save');

        return $this->client->getResponse()->getStatusCode();
    };

    // Runs the work as the controller of a link's request, with the signed-in account the request holds.
    $this->openLink = function (string $path, Closure $work): void {
        $this::getContainer()->get(RequestWork::class)->work = fn() => $work($this::getContainer()->get('security.token_storage')->getToken()->getUser(), $this->entityManager());
        $this->client->request('GET', $path);

        expect($this->client->getResponse()->getStatusCode())->toBe(200);
    };

    // Runs the work on a stored resident between the listener's two halves of a live request, and answers them as the response leaves them.
    $this->requestAsResident = function (Closure $work): Resident {
        $this->seed($resident = new Resident('ada@example.com', 'hash', ResidentRole::Tenant, new DateTimeImmutable('2020-01-01'), new ResidentAddress('Mill Lane'), 'Ada'));
        $user = $this->reload($resident);
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'account_desk'));
        $kernel = $this::getContainer()->get('kernel');
        $request = Request::create('/account-desk/_live/AccountHomePage');
        $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
        $listener = new RestoreSignedInUserListener($tokenStorage, $this::getContainer()->get('doctrine'));

        $listener->keep(new ControllerEvent($kernel, static fn(): Response => new Response(), $request, HttpKernelInterface::MAIN_REQUEST));
        $work($user, $this->entityManager());
        $listener->putBack(new ResponseEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, new Response()));

        return $user;
    };
});

it('keeps the user signed in after an edit page refused to save their own record', function (string $name, string $email, int $status): void {
    expect(($this->saveOwnRecord)($name, $email))->toBe($status)
        ->and(($this->loadNextPage)())->toBe(200)
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
})->with([
    'by the record’s validation' => [MemberConstraints::REFUSED_NAME, 'eve@example.com', 422],
    'by a halt' => [EditMember::HALTING_NAME, 'eve@example.com', 200],
]);

it('keeps an impersonator signed in after an edit page refused to save their own record', function (): void {
    ($this->openLink)('/account-desk', function (Account $user, EntityManagerInterface $entityManager): void {
        $tokenStorage = $this::getContainer()->get('security.token_storage');
        $bob = $entityManager->getRepository(Account::class)->findOneBy(['email' => 'bob@example.com']);
        $tokenStorage->setToken(new SwitchUserToken($bob, 'account_desk', $bob->getRoles(), $tokenStorage->getToken()));
    });

    expect(($this->saveOwnRecord)(MemberConstraints::REFUSED_NAME, 'eve@example.com'))->toBe(422)
        ->and(($this->loadNextPage)())->toBe(200)
        ->and($this::getContainer()->get('security.token_storage')->getToken())->toBeInstanceOf(SwitchUserToken::class)
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
});

it('keeps the user signed in after the database refused to save their own record', function (): void {
    expect(fn(): int => ($this->saveOwnRecord)('Ada', 'bob@example.com'))->toThrow(UniqueConstraintViolationException::class)
        ->and(($this->loadNextPage)())->toBe(200)
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
});

it('keeps the user signed in after a row action refused to save their own record', function (string $name, string $email, ?string $exception): void {
    $tester = $this->createLiveComponent(ListMembers::class, ['panelId' => 'profiles-desk-members'], $this->client)
        ->call('mountAction', ['name' => 'edit', 'context' => ['table' => true, 'recordKey' => (string) $this->ada->id]])
        ->set('mountedActionsData.0.name', $name)
        ->set('mountedActionsData.0.email', $email);
    $save = static fn(): mixed => $tester->call('callMountedAction');

    if ($exception === null) {
        $save();

        expect($this->client->getResponse()->getStatusCode())->toBe(422);
    } else {
        expect($save)->toThrow($exception);
    }

    expect(($this->loadNextPage)())->toBe(200)
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
})->with([
    'by the record’s validation' => [MemberConstraints::REFUSED_NAME, 'eve@example.com', null],
    'by the database' => ['Ada', 'bob@example.com', UniqueConstraintViolationException::class],
]);

it('keeps a stored change of the identifier, and the user signed in', function (): void {
    expect(($this->saveOwnRecord)('Ada', 'eve@example.com'))->toBe(200)
        ->and(($this->loadNextPage)())->toBe(200)
        ->and($this->reload($this->ada)->email)->toBe('eve@example.com');
});

it('sends a user who deleted their own account to sign in', function (): void {
    ($this->openLink)('/account-desk/email-verification/verify', static function (Account $user, EntityManagerInterface $manager): void {
        $manager->remove($user);
        $manager->flush();
    });

    expect(($this->loadNextPage)())->toBe(302);
});

it('keeps the user signed in after an emailed link changed them and stored nothing', function (string $path): void {
    ($this->openLink)($path, static function (Account $user): void {
        $user->email = 'eve@example.com';
    });

    expect(($this->loadNextPage)())->toBe(200);
})->with([
    'the verification link' => ['/account-desk/email-verification/verify'],
    'the email change link' => ['/account-desk/email-change-verification/verify'],
    'the link that blocks the change' => ['/account-desk/email-change-verification/verify/block'],
]);

it('keeps the user signed in after a flush that stored nothing, whatever it left of the manager', function (Closure $flush): void {
    ($this->openLink)('/account-desk/email-change-verification/verify', function (Account $user, EntityManagerInterface $entityManager) use ($flush): void {
        $user->email = 'bob@example.com';
        $flush($entityManager, $this::getContainer()->get('doctrine'));
    });

    expect(($this->loadNextPage)())->toBe(200);
})->with([
    'a manager reset since the database closed it' => [static function (EntityManagerInterface $entityManager, ManagerRegistry $registry): void {
        expect(static fn() => $entityManager->flush())->toThrow(UniqueConstraintViolationException::class);

        $registry->resetManager();
    }],
    'a manager still open, a listener having refused the flush' => [static function (EntityManagerInterface $entityManager): void {
        $entityManager->getEventManager()->addEventListener(Events::onFlush, new class {
            public function onFlush(): never
            {
                throw new DomainException('The change is refused.');
            }
        });

        expect(static fn() => $entityManager->flush())->toThrow(DomainException::class);
    }],
]);

it('goes by the row, whatever the entity manager holds of a flush', function (Closure $work, string $storedEmail): void {
    ($this->openLink)('/account-desk/email-change-verification/verify', $work);

    expect(($this->loadNextPage)())->toBe(200)
        ->and($this->reload($this->ada)->email)->toBe($storedEmail);
})->with([
    'a stored change, and the refused flush of another record after it' => [static function (Account $user, EntityManagerInterface $entityManager): void {
        $user->email = 'eve@example.com';
        $entityManager->flush();
        $entityManager->persist(new Account('bob@example.com', 'hash', 'Bob again'));

        expect(static fn() => $entityManager->flush())->toThrow(UniqueConstraintViolationException::class);
    }, 'eve@example.com'],
    'a flushed change an outer transaction rolled back' => [static function (Account $user, EntityManagerInterface $entityManager): void {
        $entityManager->getConnection()->beginTransaction();
        $user->email = 'eve@example.com';
        $entityManager->flush();
        $entityManager->getConnection()->rollBack();
    }, 'ada@example.com'],
]);

it('reads the row of a user the request changed, and none of one it left as loaded', function (string $name, int $reads): void {
    ($this->openLink)('/account-desk/email-change-verification/verify', static function (Account $user) use ($name): void {
        $user->name = $name;
    });

    expect($this->statementsRun())->toHaveCount($reads);
})->with([
    'changed' => ['Eve', 2],
    'as loaded' => ['Ada', 1],
]);

it('ends a session whose password another session changed while its request ran', function (): void {
    ($this->openLink)('/account-desk/email-change-verification/verify', static function (Account $user, EntityManagerInterface $entityManager): void {
        $entityManager->createQuery('UPDATE ' . Account::class . " account SET account.password = 'another hash'")->execute();
        $user->name = 'Refused';
    });

    expect(($this->loadNextPage)())->toBe(302);
});

it('ends a session that tried a new password while another session stored one', function (): void {
    ($this->openLink)('/account-desk/email-change-verification/verify', static function (Account $user, EntityManagerInterface $entityManager): void {
        $entityManager->createQuery('UPDATE ' . Account::class . " account SET account.password = 'another hash'")->execute();
        $user->password = 'refused hash';
    });

    expect(($this->loadNextPage)())->toBe(302);
});

it('keeps stored enums, dates and embeddables, and puts back refused ones', function (Closure $store, array $values): void {
    $user = ($this->requestAsResident)(static function (Resident $user, EntityManagerInterface $entityManager) use ($store): void {
        $user->role = ResidentRole::Owner;
        $user->standing = Standing::Overdue;
        $user->movedInAt = new DateTimeImmutable('2026-05-01');
        $user->address = new ResidentAddress('Harbor Road');
        $user->contact->phone = '555-0199';
        $store($entityManager);
    });

    expect([$user->role, $user->standing, $user->movedInAt->format('Y-m-d'), $user->address->street, $user->contact->phone])->toBe($values);
})->with([
    'stored, by an entity manager closed since' => [static function (EntityManagerInterface $entityManager): void {
        $entityManager->flush();
        $entityManager->close();
    }, [ResidentRole::Owner, Standing::Overdue, '2026-05-01', 'Harbor Road', '555-0199']],
    'refused' => [static fn(): null => null, [ResidentRole::Tenant, Standing::Good, '2020-01-01', 'Mill Lane', '']],
]);

it('leaves what a request stored in the row when something flushes after its response', function (Closure $work, Closure $read, mixed $stored): void {
    $user = ($this->requestAsResident)($work);
    $this->entityManager()->flush();

    expect($read($this->reload($user)))->toEqual($stored);
})->with([
    'an enum the column’s own type answers' => [static function (Resident $user, EntityManagerInterface $entityManager): void {
        $user->standing = Standing::Overdue;
        $entityManager->flush();
    }, static fn(Resident $resident): Standing => $resident->standing, Standing::Overdue],
    'a decimal with more digits than its column' => [static function (Resident $user, EntityManagerInterface $entityManager): void {
        $user->rent = '1250.500';
        $entityManager->flush();
    }, static fn(Resident $resident): float => (float) $resident->rent, 1250.5],
    // Every row hands the object back as an array, and MySQL's the keys in an order of its own.
    'a JSON document that holds an object' => [static function (Resident $user, EntityManagerInterface $entityManager): void {
        $user->preferences = ['contact' => (object) ['by' => 'mail'], 'floor' => 2];
        $entityManager->flush();
    }, static fn(Resident $resident): array => $resident->preferences, ['contact' => ['by' => 'mail'], 'floor' => 2]],
    'a value the request then replaced and never flushed' => [static function (Resident $user, EntityManagerInterface $entityManager): void {
        $user->name = 'Eve';
        $entityManager->flush();
        $user->name = 'Refused';
    }, static fn(Resident $resident): string => $resident->name, 'Eve'],
    'a readonly embeddable the request then replaced, one field of it as stored' => [static function (Resident $user, EntityManagerInterface $entityManager): void {
        $user->address = new ResidentAddress('Harbor Road', 'Quayside');
        $entityManager->flush();
        $user->address = new ResidentAddress('Harbor Road', 'Refused');
    }, static fn(Resident $resident): ResidentAddress => $resident->address, new ResidentAddress('Harbor Road', 'Quayside')],
]);

it('answers a guest’s live request on a public page', function (): void {
    $client = $this::getContainer()->get('test.client');
    $page = $this->createLiveComponent(OpenPage::class, ['panelId' => 'gated-desk'], $client)->call('ping');

    expect($page->render()->toString())->toContain('pinged by nobody')
        ->and($client->getResponse()->headers->getCookies())->toBe([]);
});

it('reads the signed-in user of a live request and not of a page load, in a kernel without Doctrine too', function (string $path, bool $isRead): void {
    $isUserLoaded = false;
    $tokenStorage = new TokenStorage();

    // Loads the user on the first read of the token, as a lazy firewall does.
    $tokenStorage->setInitializer(function () use ($tokenStorage, &$isUserLoaded): void {
        $isUserLoaded = true;
        $tokenStorage->setToken(new UsernamePasswordToken($this->ada, 'account_desk'));
    });

    $request = Request::create($path);
    $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));

    new RestoreSignedInUserListener($tokenStorage, managerRegistry: null)
        ->keep(new ControllerEvent($this::getContainer()->get('kernel'), static fn(): Response => new Response(), $request, HttpKernelInterface::MAIN_REQUEST));

    expect($isUserLoaded)->toBe($isRead);
})->with([
    'a page load' => ['/account-desk', false],
    'a live request' => ['/account-desk/_live/AccountHomePage', true],
]);

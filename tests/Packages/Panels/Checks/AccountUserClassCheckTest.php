<?php

declare(strict_types=1);

use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Panels\Auth\Pages\Register;
use Sylament\Panels\Checks\AccountUserClassCheck;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Panels\Panel;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Panels\Checks\SealedUser;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\UserInterface;

beforeEach(function (): void {
    $check = new AccountUserClassCheck(PropertyAccess::createPropertyAccessor(), $this::getContainer()->get('doctrine'));
    $accounts = static fn(string $class): array => ['security.user.provider.concrete.accounts' => $class];

    $this->onDesk = fn(string $class): array => array_values(array_filter(
        $this::securityFindings($check, userClasses: $accounts($class)),
        static fn(Finding $finding): bool => str_contains($finding->message, 'Panel "account-desk"'),
    ));

    $this->onPanel = function (Panel $panel, string $class = Account::class, ?AccountUserClassCheck $instead = null) use ($check, $accounts): array {
        $panels = $this::panelRegistryOf($panel);
        $router = new Router(new ClosureLoader(), fn(): RouteCollection => $this->loadPanelRoutes($panels, $this::getContainer()->get(ResourceRegistry::class)));

        return $this::securityFindings($instead ?? $check, $panels, router: $router, userClasses: $accounts($class));
    };
});

it('finds nothing in the account desk, whose user class does all its pages ask', function (): void {
    expect(($this->onDesk)(Account::class))->toBe([]);
});

it('reports a user class that cannot be verified on a panel that verifies emails', function (): void {
    $user = new class implements UserInterface {
        public string $name = '';
        public string $email = '';
        public string $password = '';

        public function getUserIdentifier(): string
        {
            return 'ada';
        }

        public function getRoles(): array
        {
            return [];
        }
    };

    $findings = ($this->onDesk)($user::class);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('emailVerification()', MustVerifyEmail::class)
        ->and($findings[0]->fix)->toContain(MustVerifyEmail::class);
});

it('reports a user class whose email a page cannot write', function (): void {
    $user = new class implements MustVerifyEmail, UserInterface {
        public string $name = '';
        public string $password = '';
        public private(set) string $email = '';

        public function getUserIdentifier(): string
        {
            return 'ada';
        }

        public function getRoles(): array
        {
            return [];
        }

        public function getEmailForVerification(): string
        {
            return $this->email;
        }

        public function hasVerifiedEmail(): bool
        {
            return true;
        }

        public function markEmailAsVerified(): void {}

        public function markEmailAsUnverified(): void {}
    };

    $findings = ($this->onDesk)($user::class);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('cannot write "email"')
        ->and($findings[0]->message)->not->toContain('"name"', '"password"');
});

it('judges the members each account page writes, on a user class whose constructor is private', function (Closure $panel, string $members): void {
    $findings = array_values(array_filter(($this->onPanel)($panel(Panel::make()->id('own')->path('account-desk/own')), SealedUser::class), static fn(Finding $finding): bool => str_contains($finding->message, 'cannot write')));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain(sprintf('cannot write %s on %s', $members, SealedUser::class));
})->with([
    'registration' => [fn(Panel $panel): Panel => $panel->registration(), '"name", "email", "password"'],
    'the profile' => [fn(Panel $panel): Panel => $panel->profile(), '"name", "email", "password"'],
    'a password reset' => [fn(Panel $panel): Panel => $panel->passwordReset(), '"password"'],
    'an email change link' => [fn(Panel $panel): Panel => $panel->emailChangeVerification(), '"email"'],
]);

it('reports a user class it cannot find, on a firewall whose provider is no entity provider', function (Closure $panel, string $path, string $fix, Severity $severity): void {
    $findings = ($this->onPanel)($panel());

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe($severity)
        ->and($findings[0]->message)->toContain('Panel "memory"', $path, 'signin_desk')
        ->and($findings[0]->fix)->toContain($fix);

    // Only a warning leaves the reader to tell whether it matters, so it says what would be wrong.
    expect(str_contains($findings[0]->fix, 'are no Doctrine entities'))->toBe($severity === Severity::Warning);
})->with([
    'registration and a password reset, which may name the class themselves' => [fn(): Panel => Panel::make()->id('memory')->path('signin-desk/memory')->registration()->passwordReset(), '/signin-desk/memory/register', '$userClass', Severity::Error],
    'registration alone' => [fn(): Panel => Panel::make()->id('memory')->path('signin-desk/memory')->registration(), '/signin-desk/memory/register', '$userClass', Severity::Error],
    'a password reset alone' => [fn(): Panel => Panel::make()->id('memory')->path('signin-desk/memory')->passwordReset(), '/signin-desk/memory/password-reset/request', '$userClass', Severity::Error],
    'the profile, which works on the signed-in user' => [fn(): Panel => Panel::make()->id('memory')->path('signin-desk/memory')->profile(), '/signin-desk/memory/profile', '"entity" provider', Severity::Warning],
    'the verification link, which works on the signed-in user too' => [fn(): Panel => Panel::make()->id('memory')->path('signin-desk/memory')->emailVerification(), '/signin-desk/memory/email-verification/verify', '"entity" provider', Severity::Warning],
    // The guest page is a controller the check cannot ask, so the path is the profile's and the severity the panel's.
    'the profile beside a registration controller' => [fn(): Panel => Panel::make()->id('memory')->path('signin-desk/memory')->profile()->registration('App\\SomeController'), '/signin-desk/memory/profile', '"entity" provider', Severity::Error],
    'an email change link, likewise' => [fn(): Panel => Panel::make()->id('memory')->path('signin-desk/memory')->emailChangeVerification(), '/signin-desk/memory/email-change-verification/verify', '"entity" provider', Severity::Warning],
]);

it('says to cover an account page with a firewall where none matches it', function (): void {
    $panels = $this::panelRegistryOf(Panel::make()->id('open')->path('account-desk/open')->profile());
    $router = new Router(new ClosureLoader(), fn(): RouteCollection => $this->loadPanelRoutes($panels, $this::getContainer()->get(ResourceRegistry::class)));

    $findings = $this::securityFindings(new AccountUserClassCheck(PropertyAccess::createPropertyAccessor()), $panels, router: $router, security: $this::securityWithoutFirewall());

    expect($findings)->toHaveCount(1)
        // Nobody can be signed in there, so no provider of the application's own makes the page work.
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('no firewall covers it')
        ->and($findings[0]->fix)->toContain('Cover the panel with a firewall')->not->toContain('are no Doctrine entities');
});

it('takes the class a guest page names, and leaves a page that decides it in getUserClass() to do so', function (Closure $page): void {
    expect(($this->onPanel)(Panel::make()->id('memory')->path('signin-desk/memory')->registration($page())))->toBe([]);
})->with([
    'the property' => [fn(): string => (new class extends Register {
        protected string $userClass = Account::class;
    })::class],
    'the method' => [fn(): string => (new class extends Register {
        protected function getUserClass(): string
        {
            return Account::class;
        }
    })::class],
]);

it('takes the class a guest page names for the signed-in pages of a firewall that tells none', function (): void {
    $page = (new class extends Register {
        protected string $userClass = Account::class;
    })::class;

    expect(($this->onPanel)(Panel::make()->id('memory')->path('signin-desk/memory')->registration($page)->profile()))->toBe([]);
});

it('reports a $userClass of a page that names no class, rather than judging the firewall\'s', function (): void {
    $page = (new class extends Register {
        protected string $userClass = 'App\\Entity\\Missing';
    })::class;

    $findings = ($this->onPanel)(Panel::make()->id('own')->path('account-desk/own')->registration($page));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "own"', $page, 'App\\Entity\\Missing')
        ->and($findings[0]->fix)->toContain('$userClass');
});

it('leaves the members of a page an application subclasses to it, since its form may drop a field', function (): void {
    $user = new class implements UserInterface {
        public function getUserIdentifier(): string
        {
            return 'ada';
        }

        public function getRoles(): array
        {
            return [];
        }
    };

    expect(($this->onPanel)(Panel::make()->id('own')->path('account-desk/own')->registration((new class extends Register {})::class), $user::class))->toBe([]);
});

it('reports a user class the registration page cannot build, since its constructor requires arguments', function (): void {
    $user = new class ('Ada') implements UserInterface {
        public string $email = '';
        public string $password = '';

        public function __construct(public string $name) {}

        public function getUserIdentifier(): string
        {
            return 'ada';
        }

        public function getRoles(): array
        {
            return [];
        }
    };

    $findings = ($this->onPanel)(Panel::make()->id('own')->path('account-desk/own')->registration(), $user::class);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "own"', 'constructor', $user::class)
        ->and($findings[0]->fix)->toContain('makeUser()', 'a default for every argument')
        // A page of the application's own builds its user as it likes.
        ->and(($this->onPanel)(Panel::make()->id('own')->path('account-desk/own')->registration((new class extends Register {})::class), $user::class))->toBe([])
        ->and(($this->onPanel)(Panel::make()->id('own')->path('account-desk/own')->profile(), $user::class))->toBe([]);
});

it('reports a user class the registration page cannot build, since its constructor is private', function (): void {
    $findings = ($this->onPanel)(Panel::make()->id('own')->path('account-desk/own')->registration(), SealedUser::class);

    expect(array_last($findings)?->message)->toContain('Panel "own"', 'constructor is not public', SealedUser::class);
});

it('reports a user class that maps no field email, on a panel whose pages look its users up by one', function (Closure $panel): void {
    $lookup = static fn(array $findings): array => array_values(array_filter($findings, static fn(Finding $finding): bool => str_contains($finding->message, 'maps no field "email"')));

    $findings = $lookup(($this->onPanel)($panel(Panel::make()->id('own')->path('account-desk/own')), Garden::class));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "own"', Garden::class)
        ->and($findings[0]->fix)->toContain(Garden::class, '"email"')
        // Without Doctrine there is no metadata to read.
        ->and($lookup(($this->onPanel)($panel(Panel::make()->id('own')->path('account-desk/own')), Garden::class, new AccountUserClassCheck(PropertyAccess::createPropertyAccessor()))))->toBe([])
        ->and($lookup(($this->onPanel)($panel(Panel::make()->id('own')->path('account-desk/own')))))->toBe([]);
})->with([
    'registration' => [fn(Panel $panel): Panel => $panel->registration()],
    'a password reset' => [fn(Panel $panel): Panel => $panel->passwordReset()],
    'the shipped reset page alone' => [fn(Panel $panel): Panel => $panel->passwordReset('App\\RequestController')],
    'the shipped request page alone' => [fn(Panel $panel): Panel => $panel->passwordReset(resetAction: 'App\\ResetController')],
    'email change verification' => [fn(Panel $panel): Panel => $panel->emailChangeVerification()],
    'the profile' => [fn(Panel $panel): Panel => $panel->profile()],
]);

it('keeps its other findings where Doctrine needs a database to read the metadata and there is none', function (): void {
    $registry = $this->createStub(ManagerRegistry::class);
    // What a manager with a generated id and no configured serverVersion throws while it asks for the platform.
    $registry->method('getManagerForClass')->willThrowException(new class extends RuntimeException implements DatabaseException {});

    $findings = ($this->onPanel)(Panel::make()->id('own')->path('account-desk/own')->registration(), Garden::class, new AccountUserClassCheck(PropertyAccess::createPropertyAccessor(), $registry));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('cannot write');
});

it("leaves the lookups of an application's own account page or controller to it", function (Closure $panel): void {
    // Verification makes the check judge the class even where a controller tells it nothing.
    $findings = ($this->onPanel)($panel(Panel::make()->id('own')->path('account-desk/own')->emailVerification()), Garden::class);

    expect(array_filter($findings, static fn(Finding $finding): bool => str_contains($finding->message, 'maps no field')))->toBe([]);
})->with([
    'a registration controller' => [fn(Panel $panel): Panel => $panel->registration('App\\SomeController')],
    'a registration page' => [fn(Panel $panel): Panel => $panel->registration((new class extends Register {})::class)],
    'password reset controllers' => [fn(Panel $panel): Panel => $panel->passwordReset('App\\RequestController', 'App\\ResetController')],
    'a profile page' => [fn(Panel $panel): Panel => $panel->profile((new class extends EditProfile {})::class)],
]);

it('leaves the email field alone on a panel that only verifies emails', function (): void {
    $findings = ($this->onPanel)(Panel::make()->id('own')->path('account-desk/own')->emailVerification(), Garden::class);

    expect(array_filter($findings, static fn(Finding $finding): bool => str_contains($finding->message, 'maps no field')))->toBe([]);
});

it('warns of a user class that decides itself whether a password change ends its sessions', function (): void {
    $user = new class implements EquatableInterface, MustVerifyEmail, UserInterface {
        public string $name = '';
        public string $email = '';
        public string $password = '';

        public function getUserIdentifier(): string
        {
            return 'ada';
        }

        public function getRoles(): array
        {
            return [];
        }

        public function isEqualTo(UserInterface $user): bool
        {
            return true;
        }

        public function getEmailForVerification(): string
        {
            return $this->email;
        }

        public function hasVerifiedEmail(): bool
        {
            return true;
        }

        public function markEmailAsVerified(): void {}

        public function markEmailAsUnverified(): void {}
    };

    $findings = ($this->onDesk)($user::class);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('EquatableInterface', 'password');
});

it('reports nothing for a panel that uses none of the account pages', function (): void {
    expect(($this->onPanel)(Panel::make()->id('plain')->path('signin-desk/plain')->login()))->toBe([]);
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect($this::securityFindings(new AccountUserClassCheck(PropertyAccess::createPropertyAccessor()), withSecurity: false))->toBe([]);
});

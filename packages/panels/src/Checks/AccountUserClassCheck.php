<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\Mapping\ClassMetadata;
use ReflectionClass;
use ReflectionMethod;
use Sylament\Panels\Auth\Concerns\HasUserClass;
use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Panels\Auth\Pages\PasswordReset\RequestPasswordReset;
use Sylament\Panels\Auth\Pages\PasswordReset\ResetPassword;
use Sylament\Panels\Auth\Pages\Register;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\User\EquatableInterface;

/**
 * Judges the user class the account pages of a panel work on.
 *
 * @internal
 */
class AccountUserClassCheck implements Check
{
    public function __construct(
        private readonly PropertyAccessorInterface $propertyAccessor,
        private readonly ?ManagerRegistry $managerRegistry = null,
    ) {}

    public function getSubject(): string
    {
        return 'account page user class';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        if (! $context->hasSecurity()) {
            return;
        }

        foreach ($context->getPanels() as $id => $panel) {
            yield from $this->checkPanel($context, $panel, $id);
        }
    }

    /**
     * @return iterable<Finding>
     */
    private function checkPanel(PanelCheckContext $context, Panel $panel, string $id): iterable
    {
        /** @var array<class-string, array<string, true>> $members each user class the pages work on => the members they write */
        $members = [];
        $declared = null;
        /** @var array<class-string, true> $built the classes the shipped registration page builds */
        $built = [];
        $decidesItself = false;
        $unknown = null;

        foreach ($this->getGuestPages($panel) as [$routeName, $page, $written]) {
            if (! is_string($page) || ! is_subclass_of($page, Page::class) || ! method_exists($page, 'getUserClass')) {
                continue;
            }

            // A page that overrides getUserClass() answers the class itself, which a check cannot ask without a request.
            if (new ReflectionMethod($page, 'getUserClass')->getFileName() !== new ReflectionClass(HasUserClass::class)->getFileName()) {
                $decidesItself = true;

                continue;
            }

            $named = new ReflectionClass($page)->getDefaultProperties()['userClass'] ?? null;

            // The page asks for the class it names, so the firewall's is no stand-in for one that does not exist.
            if (is_string($named) && ! class_exists($named) && ! interface_exists($named)) {
                yield $this->reportMissingClass($id, $page, $named);

                continue;
            }

            $named = is_string($named) && class_exists($named) ? $named : null;
            $declared ??= $named;

            foreach ($this->getUrls($context, $panel, $routeName) as ['path' => $path, 'host' => $host]) {
                $class = $named ?? $context->getFirewallUserClass($path, $host);

                if ($class === null) {
                    $unknown ??= [$path, $host, true];

                    continue;
                }

                foreach ($written as $member) {
                    $members[$class][$member] = true;
                }

                $members[$class] ??= [];

                if ($page === Register::class) {
                    $built[$class] = true;
                }
            }
        }

        foreach ($this->getSignedInRoutes($panel) as [$routeName, $written]) {
            foreach ($this->getUrls($context, $panel, $routeName) as ['path' => $path, 'host' => $host]) {
                $class = $context->getFirewallUserClass($path, $host) ?? $declared;

                if ($class === null) {
                    if (! $decidesItself) {
                        $unknown ??= [$path, $host, false];
                    }

                    continue;
                }

                foreach ($written as $member) {
                    $members[$class][$member] = true;
                }

                $members[$class] ??= [];
            }
        }

        if ($unknown !== null) {
            yield $this->reportUnknownClass($context, $panel, $id, ...$unknown);
        }

        foreach ($members as $class => $written) {
            yield from $this->checkClass($panel, $id, $class, array_keys($written));
        }

        foreach (array_keys($built) as $class) {
            $constructor = new ReflectionClass($class)->getConstructor();

            if ($constructor instanceof ReflectionMethod && (! $constructor->isPublic() || $constructor->getNumberOfRequiredParameters() > 0)) {
                yield $this->reportUnbuildableClass($id, $class);
            }
        }
    }

    /**
     * The Doctrine metadata of the class, null without Doctrine, for a class no manager maps, which is no entity, and
     * where reading it needs a database that does not answer.
     *
     * @param class-string $class
     *
     * @return ClassMetadata<object>|null
     */
    private function getMetadata(string $class): ?ClassMetadata
    {
        try {
            return $this->managerRegistry?->getManagerForClass($class)?->getClassMetadata($class);
        } catch (DatabaseException) {
            // A generated identifier without a configured serverVersion makes Doctrine ask the server for its platform,
            // and a build without one must not lose the check's other findings.
            return null;
        }
    }

    /**
     * Whether a shipped page, or the email change link, looks users up by their email; an application's own page or
     * controller may look them up otherwise.
     */
    private function looksUpByEmail(Panel $panel): bool
    {
        return $panel->getRegistrationRouteAction() === Register::class
            || ($panel->hasPasswordReset() && ($panel->getRequestPasswordResetRouteAction() === RequestPasswordReset::class || $panel->getResetPasswordRouteAction() === ResetPassword::class))
            || ($panel->hasProfile() && $panel->getProfilePage() === EditProfile::class)
            || $panel->hasEmailChangeVerification();
    }

    /**
     * @return list<array{string, mixed, list<string>}> each guest page's route name, its action, and the members the
     *                                                  shipped page writes, none for an application's own page, whose
     *                                                  form may drop a field
     */
    private function getGuestPages(Panel $panel): array
    {
        $pages = [];

        if ($panel->hasRegistration()) {
            $action = $panel->getRegistrationRouteAction();
            $pages[] = ['auth.register', $action, $action === Register::class ? ['name', 'email', 'password'] : []];
        }

        if ($panel->hasPasswordReset()) {
            $action = $panel->getResetPasswordRouteAction();
            $pages[] = ['auth.password-reset.request', $panel->getRequestPasswordResetRouteAction(), []];
            $pages[] = ['auth.password-reset.reset', $action, $action === ResetPassword::class ? ['password'] : []];
        }

        return $pages;
    }

    /**
     * @return list<array{string, list<string>}> each route that works on the signed-in user, and the members it writes
     */
    private function getSignedInRoutes(Panel $panel): array
    {
        $routes = [];

        if ($panel->hasProfile()) {
            $routes[] = ['auth.profile', $panel->getProfilePage() === EditProfile::class ? ['name', 'email', 'password'] : []];
        }

        if ($panel->hasEmailVerification()) {
            $routes[] = ['auth.email-verification.verify', []];
        }

        if ($panel->hasEmailChangeVerification()) {
            $routes[] = ['auth.email-change-verification.verify', ['email']];
        }

        return $routes;
    }

    /**
     * @return iterable<array{path: string, host: string|null}>
     */
    private function getUrls(PanelCheckContext $context, Panel $panel, string $routeName): iterable
    {
        foreach ($context->getPanelRoutes($panel, $routeName) as $route) {
            $url = $context->getProbeUrl($route);

            if ($url !== null) {
                yield $url;
            }
        }
    }

    /**
     * @param class-string $class
     */
    private function reportUnbuildableClass(string $id, string $class): Finding
    {
        return new Finding(
            Severity::Error,
            sprintf('Panel "%s" registers users through %s, which builds a %s with no arguments, but its constructor is not public or requires some, so every registration fails.', $id, Register::class, $class),
            sprintf('Override makeUser() on your own subclass of the page, and name it in registration(), or make the constructor of %s public with a default for every argument.', $class),
        );
    }

    private function reportMissingClass(string $id, string $page, string $class): Finding
    {
        return new Finding(
            Severity::Error,
            sprintf('Panel "%s" has an account page, %s, whose $userClass names %s, which does not exist, so the page fails.', $id, $page, $class),
            sprintf('Set $userClass on %s to the class of your users, or remove the property and let the firewall tell it.', $page),
        );
    }

    private function reportUnknownClass(PanelCheckContext $context, Panel $panel, string $id, string $path, ?string $host, bool $isGuestPage): Finding
    {
        $firewall = $context->getRequestAccess('GET', $path, $host)?->firewall;
        // The pages for signed-in users work when the application's own provider loads Doctrine entities, which the check cannot tell; without a firewall nobody is signed in.
        $severity = $firewall === null || $panel->hasRegistration() || $panel->hasPasswordReset() ? Severity::Error : Severity::Warning;

        return new Finding(
            $severity,
            sprintf(
                'Panel "%s" has an account page at %s that works on your users, and their class is unknown: %s.',
                $id,
                $path,
                $firewall === null ? 'no firewall covers it' : sprintf('its firewall, "%s", loads them through no Doctrine entity provider', $firewall),
            ),
            sprintf(
                '%s in config/packages/security.yaml%s.%s',
                $firewall === null ? 'Cover the panel with a firewall that has an "entity" provider' : sprintf('Give the firewall "%s" an "entity" provider', $firewall),
                $isGuestPage ? ', or set protected string $userClass on your own subclass of the page' : '',
                $severity === Severity::Warning ? ' If your users are no Doctrine entities, the profile page and the verification links fail for them; if your own provider loads entities, they work.' : '',
            ),
        );
    }

    /**
     * @param class-string $class
     * @param list<string> $written
     *
     * @return iterable<Finding>
     */
    private function checkClass(Panel $panel, string $id, string $class, array $written): iterable
    {
        if ($panel->hasEmailVerification() && ! is_a($class, MustVerifyEmail::class, true)) {
            yield new Finding(
                Severity::Error,
                sprintf('Panel "%s" calls emailVerification(), but its user class, %s, does not implement %s, so the panel cannot tell whether an address is verified.', $id, $class, MustVerifyEmail::class),
                sprintf('Implement %s on %s, or remove the emailVerification() call.', MustVerifyEmail::class, $class),
            );
        }

        $reflection = new ReflectionClass($class);
        // isWritable() reads the class alone, so no constructor runs, and a private one builds the instance too.
        $user = ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isEnum()) ? null : $reflection->newInstanceWithoutConstructor();
        $unwritable = $user === null ? [] : array_values(array_filter($written, fn(string $member): bool => ! $this->propertyAccessor->isWritable($user, $member)));

        $metadata = $this->looksUpByEmail($panel) ? $this->getMetadata($class) : null;

        if ($metadata instanceof ClassMetadata && ! $metadata->hasField('email')) {
            yield new Finding(
                Severity::Error,
                sprintf('Panel "%s" has account pages that look users up by their email, but %s maps no field "email", so those lookups fail.', $id, $class),
                sprintf('Map a field "email" on %s, which holds the address the user signs up and resets a password with, or remove the account pages that need it.', $class),
            );
        }

        if ($unwritable !== []) {
            yield new Finding(
                Severity::Error,
                sprintf('Panel "%s" has account pages that cannot write "%s" on %s, which they save through a setter or a public property.', $id, implode('", "', $unwritable), $class),
                sprintf('Give %s a setter or a publicly writable property for each, or use your own page, whose form leaves the field out.', $class),
            );
        }

        if (($panel->hasPasswordReset() || $panel->hasProfile()) && is_a($class, EquatableInterface::class, true)) {
            yield new Finding(
                Severity::Warning,
                sprintf('Panel "%s" signs in %s, which implements EquatableInterface, whose isEqualTo() alone decides whether a session ends, so a new password may leave other sessions signed in.', $id, $class),
                sprintf('Drop the interface from %1$s and let Symfony compare the password, or compare it in %1$s::isEqualTo(), where the user of the session holds a crc32c hash of it when the class has the __serialize() make:user writes.', $class),
            );
        }
    }
}
